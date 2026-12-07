<?php

namespace App\Services;

use App\Models\CardActivityLog;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RandomForestKnowledgeTracingService
{
    public function runKnowledgeTracing(string $action = 'predict_all', ?int $targetStudentId = null): array
    {
        $studentsQuery = Student::with('classRoom')->orderBy('class_room_id')->orderBy('name');
        if ($targetStudentId !== null) {
            $studentsQuery->where('id', $targetStudentId);
        }
        $students = $studentsQuery->get();

        $questionsMap = Question::with('category')->get()->keyBy('id');
        $allCards = RfidCard::all();

        $studentFeatures = [];
        foreach ($students as $student) {
            $sessions = LearningSession::where('student_id', $student->id)
                ->where('status', 'completed')
                ->get();

            if ($sessions->isEmpty()) {
                $studentFeatures[] = [
                    'student_id'         => $student->id,
                    'student_name'       => $student->name,
                    'student_number'     => $student->student_number,
                    'class_name'         => $student->classRoom?->name ?? '-',
                    'has_history'        => false,
                    'acc_swara'          => 0,
                    'acc_ngalagena'      => 0,
                    'acc_rarangken'      => 0,
                    'overall_accuracy'   => 0,
                    'avg_duration_per_q' => 0,
                    'error_rate'         => 0,
                    'total_sessions'     => 0,
                ];
                continue;
            }

            $sessionIds = $sessions->pluck('id')->all();
            $logs = CardActivityLog::whereIn('learning_session_id', $sessionIds)->get();

            $totalLogs = $logs->count();
            $correctLogs = $logs->where('is_correct', true)->count();
            $wrongLogs = $logs->where('is_correct', false)->count();
            $overallAcc = $totalLogs > 0 ? round(($correctLogs / $totalLogs) * 100, 1) : 0;
            $errorRate = $totalLogs > 0 ? round(($wrongLogs / $totalLogs) * 100, 1) : 0;

            $swaraLogs = $logs->filter(function ($log) use ($questionsMap) {
                $cat = strtolower((string) ($questionsMap->get($log->question_id)?->category?->name ?? ''));
                return str_contains($cat, 'swara');
            });

            $ngalagenaLogs = $logs->filter(function ($log) use ($questionsMap) {
                $cat = strtolower((string) ($questionsMap->get($log->question_id)?->category?->name ?? ''));
                return str_contains($cat, 'ngalagena') || str_contains($cat, 'pengenalan');
            });

            $rarangkenLogs = $logs->filter(function ($log) use ($questionsMap, $allCards) {
                $cat = strtolower((string) ($questionsMap->get($log->question_id)?->category?->name ?? ''));
                if (str_contains($cat, 'campur') || str_contains($cat, 'rarangken')) {
                    return true;
                }
                foreach (explode(',', (string) $log->card_uid) as $uid) {
                    $upper = mb_strtoupper(trim($uid), 'UTF-8');
                    $card = $allCards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);
                    if ($card && strtolower((string) $card->type) === 'rarangken') {
                        return true;
                    }
                }
                return false;
            });

            $accSwara = $swaraLogs->count() > 0
                ? round(($swaraLogs->where('is_correct', true)->count() / $swaraLogs->count()) * 100, 1)
                : $overallAcc;

            $accNgalagena = $ngalagenaLogs->count() > 0
                ? round(($ngalagenaLogs->where('is_correct', true)->count() / $ngalagenaLogs->count()) * 100, 1)
                : $overallAcc;

            $accRarangken = $rarangkenLogs->count() > 0
                ? round(($rarangkenLogs->where('is_correct', true)->count() / $rarangkenLogs->count()) * 100, 1)
                : $overallAcc;

            $totalSec = 0;
            $totalQCount = 0;
            foreach ($sessions as $s) {
                $qIds = is_array($s->question_ids) ? $s->question_ids : (json_decode($s->question_ids ?? '[]', true) ?: []);
                $qCount = max(1, count($qIds));
                $totalQCount += $qCount;
                if ($s->started_at && $s->ended_at) {
                    $totalSec += max(1, Carbon::parse($s->started_at)->diffInSeconds(Carbon::parse($s->ended_at)));
                }
            }
            $avgDurPerQ = $totalQCount > 0 ? round($totalSec / $totalQCount, 1) : 25.0;

            $studentFeatures[] = [
                'student_id'         => $student->id,
                'student_name'       => $student->name,
                'student_number'     => $student->student_number,
                'class_name'         => $student->classRoom?->name ?? '-',
                'has_history'        => true,
                'acc_swara'          => $accSwara,
                'acc_ngalagena'      => $accNgalagena,
                'acc_rarangken'      => $accRarangken,
                'overall_accuracy'   => $overallAcc,
                'avg_duration_per_q' => $avgDurPerQ,
                'error_rate'         => $errorRate,
                'total_sessions'     => $sessions->count(),
            ];
        }

        Storage::disk('local')->makeDirectory('ai');
        $tempFileName = 'ai/payload_' . Str::random(10) . '.json';
        $modelFullPath = storage_path('app/ai/rf_knowledge_tracing.pkl');

        Storage::disk('local')->put($tempFileName, json_encode([
            'action'     => $action,
            'model_path' => $modelFullPath,
            'students'   => $studentFeatures,
        ], JSON_UNESCAPED_UNICODE));

        $payloadFullPath = Storage::disk('local')->path($tempFileName);
        $scriptFullPath = base_path('ai/knowledge_tracing_rf.py');

        $envVars = array_filter([
            'SYSTEMROOT'       => getenv('SYSTEMROOT') ?: 'C:\\Windows',
            'WINDIR'           => getenv('WINDIR') ?: 'C:\\Windows',
            'PATH'             => getenv('PATH') ?: '',
            'TEMP'             => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP'              => getenv('TMP') ?: sys_get_temp_dir(),
            'USERPROFILE'      => getenv('USERPROFILE') ?: '',
            'HOMEDRIVE'        => getenv('HOMEDRIVE') ?: 'C:',
            'HOMEPATH'         => getenv('HOMEPATH') ?: '\\Users\\Default',
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUTF8'       => '1',
        ]);

        $result = Process::timeout(60)->env($envVars)->run(['python', $scriptFullPath, $payloadFullPath]);
        Storage::disk('local')->delete($tempFileName);

        if ($result->failed()) {
            return [
                'status'  => 'error',
                'message' => 'Gagal menjalankan model Python Random Forest: ' . $result->errorOutput(),
            ];
        }

        $rawOutput = trim($result->output());
        $jsonStart = strpos($rawOutput, '{');
        if ($jsonStart !== false && $jsonStart > 0) {
            $rawOutput = substr($rawOutput, $jsonStart);
        }

        $decoded = json_decode($rawOutput, true);
        if (! is_array($decoded) || ($decoded['status'] ?? '') !== 'success') {
            return [
                'status'  => 'error',
                'message' => 'Output model Random Forest tidak valid: ' . mb_substr($rawOutput, 0, 200),
            ];
        }

        $featuresById = collect($studentFeatures)->keyBy('student_id');
        $enrichedPredictions = [];

        foreach ($decoded['predictions'] ?? [] as $pred) {
            $stId = $pred['student_id'];
            $feat = $featuresById->get($stId, []);

            if (! empty($pred['has_history'])) {
                Student::where('id', $stId)->update([
                    'mastery_status' => $pred['predicted_status'],
                    'weakness_focus' => $pred['weakness_focus'],
                ]);
            }

            $enrichedPredictions[] = array_merge($feat, $pred);
        }

        $decoded['predictions'] = $enrichedPredictions;

        return $decoded;
    }
}