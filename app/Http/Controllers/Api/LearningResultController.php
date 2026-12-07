<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CardActivityLog;
use App\Models\ClassRoom;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearningResultController extends Controller
{
    private function ownedClassesQuery(Request $request)
    {
        $userId = $request->user()?->id;
        return ClassRoom::where('user_id', $userId ?? 0);
    }

    public function index(Request $request): JsonResponse
    {
        $ownedClassIds = $this->ownedClassesQuery($request)->pluck('id');

        $query = LearningSession::with(['student.classRoom'])
            ->whereIn('status', ['completed', 'active'])
            ->whereHas('student', fn ($q) => $q->whereIn('class_room_id', $ownedClassIds))
            ->orderByDesc('updated_at');

        // Filter Kelas
        if ($request->filled('class_room_id') && $request->class_room_id !== 'all') {
            $classId = $request->class_room_id;
            $query->whereHas('student', fn ($q) => $q->where('class_room_id', $classId));
        }

        // Filter Mode (latihan / ujian)
        if ($request->filled('mode') && in_array($request->mode, ['latihan', 'ujian'], true)) {
            $query->where('mode', $request->mode);
        }

        // Pencarian Nama Siswa / Kode Sesi
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('session_code', 'like', "%{$search}%")
                  ->orWhereHas('student', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('student_number', 'like', "%{$search}%");
                  });
            });
        }

        $sessions = $query->get();
        $questionsMap = Question::with('category')->get()->keyBy('id');

        $formatted = $sessions->map(function (LearningSession $session) use ($questionsMap) {
            $student = $session->student;
            $name = $student?->name ?? 'Siswa';
            $parts = preg_split('/\s+/', trim($name));
            $initials = strtoupper(
                mb_substr($parts[0] ?? 'S', 0, 1) .
                (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')
            );

            $qIds = is_array($session->question_ids)
                ? $session->question_ids
                : (json_decode($session->question_ids ?? '[]', true) ?: []);

            $firstQ = ! empty($qIds) ? $questionsMap->get($qIds[0]) : null;
            $levelLabel = $firstQ?->category?->name ?? ucfirst((string) ($session->level ?? 'Umum'));

            $logs = CardActivityLog::where('learning_session_id', $session->id)->get();
            $benar = $logs->where('is_correct', true)->count();
            $salah = $logs->where('is_correct', false)->count();
            $totalPercobaan = $logs->count();
            $accuracy = $totalPercobaan > 0 ? (int) round(($benar / $totalPercobaan) * 100) : 0;

            $durationSec = 0;
            $durationLabel = '-';
            if ($session->started_at && $session->ended_at) {
                $durationSec = max(1, Carbon::parse($session->started_at)->diffInSeconds(Carbon::parse($session->ended_at)));
                $durationLabel = $durationSec >= 60
                    ? floor($durationSec / 60) . 'm ' . ($durationSec % 60) . 'd'
                    : $durationSec . ' detik';
            }

            $masteryKey = 'belum';
            $masteryLabel = 'Belum Menguasai';
            if ($session->status === 'active') {
                $masteryKey = 'active';
                $masteryLabel = 'Sedang Berlangsung';
            } elseif ($accuracy >= 80) {
                $masteryKey = 'menguasai';
                $masteryLabel = 'Menguasai';
            } elseif ($accuracy >= 50) {
                $masteryKey = 'cukup';
                $masteryLabel = 'Cukup Menguasai';
            }

            $timestamp = $session->ended_at ?? $session->updated_at ?? $session->created_at;

            return [
                'id'              => $session->id,
                'session_code'    => $session->session_code,
                'student_name'    => $name,
                'student_number'  => $student?->student_number ?? '-',
                'initials'        => $initials,
                'class_name'      => $student?->classRoom?->name ?? '-',
                'mode'            => $session->mode === 'ujian' ? 'ujian' : 'latihan',
                'mode_label'      => $session->mode === 'ujian' ? 'Ujian' : 'Latihan',
                'level_label'     => $levelLabel,
                'total_questions' => max(1, count($qIds)),
                'benar'           => $benar,
                'salah'           => $salah,
                'total_percobaan' => $totalPercobaan,
                'accuracy'        => $accuracy,
                'duration_sec'    => $durationSec,
                'duration_label'  => $durationLabel,
                'mastery_key'     => $masteryKey,
                'mastery_label'   => $masteryLabel,
                'date_label'      => $timestamp?->format('d M Y, H:i') . ' WIB',
            ];
        });

        // Filter Status Penguasaan setelah skor dihitung
        if ($request->filled('mastery') && $request->mastery !== 'all') {
            $mFilter = $request->mastery;
            $formatted = $formatted->filter(fn ($row) => $row['mastery_key'] === $mFilter)->values();
        } else {
            $formatted = $formatted->values();
        }

        // Statistik Ringkasan
        $completedRows = $formatted->where('mastery_key', '!=', 'active');
        $totalSessions = $formatted->count();
        $examCount = $formatted->where('mode', 'ujian')->count();
        $practiceCount = $formatted->where('mode', 'latihan')->count();
        $avgAccuracy = $completedRows->count() > 0
            ? round($completedRows->avg('accuracy'), 1)
            : 0;
        $passedCount = $completedRows->where('accuracy', '>=', 80)->count();
        $passRate = $completedRows->count() > 0
            ? (int) round(($passedCount / $completedRows->count()) * 100)
            : 0;

        $avgDurSec = $completedRows->where('duration_sec', '>', 0)->avg('duration_sec');
        $avgDurationLabel = $avgDurSec
            ? ($avgDurSec >= 60 ? floor($avgDurSec / 60) . 'm ' . round($avgDurSec % 60) . 'd' : round($avgDurSec) . ' detik')
            : '-';

        return response()->json([
            'status' => 'success',
            'summary' => [
                'total_sessions' => $totalSessions,
                'exam_count'     => $examCount,
                'practice_count' => $practiceCount,
                'avg_accuracy'   => $avgAccuracy,
                'pass_rate'      => $passRate,
                'avg_duration'   => $avgDurationLabel,
            ],
            'classes' => $this->ownedClassesQuery($request)->orderBy('name')->get(['id', 'name']),
            'data'    => $formatted,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $ownedClassIds = $this->ownedClassesQuery($request)->pluck('id');

        $session = LearningSession::with(['student.classRoom'])
            ->whereHas('student', fn ($q) => $q->whereIn('class_room_id', $ownedClassIds))
            ->findOrFail($id);

        $qIds = is_array($session->question_ids)
            ? $session->question_ids
            : (json_decode($session->question_ids ?? '[]', true) ?: []);

        $questionsMap = Question::with('category')->whereIn('id', $qIds)->get()->keyBy('id');
        $allCards = RfidCard::all();

        $state = is_array($session->board_slots_state)
            ? $session->board_slots_state
            : (json_decode($session->board_slots_state ?? '[]', true) ?: []);
        $answersMap = is_array($state['answers_by_question'] ?? null) ? $state['answers_by_question'] : [];

        $logs = CardActivityLog::where('learning_session_id', $session->id)
            ->orderBy('id')
            ->get();

        $questionBreakdown = [];
        foreach ($qIds as $idx => $qId) {
            $q = $questionsMap->get($qId);
            if (! $q) continue;

            $studentUids = array_values((array) ($answersMap[(string) $idx] ?? []));
            $studentGlyph = '';
            foreach ($studentUids as $uIdx => $uid) {
                $upper = mb_strtoupper(trim((string) $uid), 'UTF-8');
                $card = $allCards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);
                $char = $card?->char_sundanese ?: ($card?->name ?: $uid);
                if ($uIdx > 0 && strtolower((string) ($card?->type ?? '')) === 'rarangken') {
                    $char = str_replace("\u{25CC}", '', (string) $char);
                }
                $studentGlyph .= $char;
            }

            $qLogs = $logs->where('question_id', $q->id);
            $isCorrect = $qLogs->isNotEmpty()
                ? ($qLogs->where('is_correct', false)->count() === 0 && $qLogs->where('is_correct', true)->count() > 0)
                : false;

            $questionBreakdown[] = [
                'number'         => $idx + 1,
                'category'       => $q->category?->name ?? 'Umum',
                'latin_text'     => $q->latin_text ?: ($q->word_target ?: $q->title),
                'target_aksara'  => $q->sundanese_text ?: '-',
                'student_aksara' => $studentGlyph !== '' ? $studentGlyph : '(Belum dijawab)',
                'is_correct'     => $isCorrect,
                'attempts'       => $qLogs->count(),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'           => $session->id,
                'session_code' => $session->session_code,
                'student_name' => $session->student?->name ?? 'Siswa',
                'class_name'   => $session->student?->classRoom?->name ?? '-',
                'mode'         => $session->mode === 'ujian' ? 'Ujian' : 'Latihan',
                'questions'    => $questionBreakdown,
                'logs'         => $logs->map(fn ($l) => [
                    'id'         => $l->id,
                    'is_correct' => (bool) $l->is_correct,
                    'notes'      => $l->notes,
                    'time'       => $l->created_at?->format('H:i:s'),
                ])->values(),
            ],
        ]);
    }
}