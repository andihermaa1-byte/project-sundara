<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CardActivityLog;
use App\Models\Category;
use App\Models\ClassRoom;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function summary(Request $request)
    {
        $userId = (int) $request->user()->id;
        $hasQuestionUserId = Schema::hasColumn('questions', 'user_id');

        // Kelas & Siswa milik akun yang sedang login
        $classes = ClassRoom::where('user_id', $userId)
            ->orderBy('name')
            ->get(['id', 'name', 'academic_year']);

        $ownedClassIds = $classes->pluck('id')->filter()->values();

        $studentsQuery = $ownedClassIds->isNotEmpty()
            ? Student::whereIn('class_room_id', $ownedClassIds)
            : Student::whereRaw('1 = 0');

        $ownedStudentIds = (clone $studentsQuery)->pluck('id')->filter()->values();

        $totalStudents = (clone $studentsQuery)->count();
        $studentsWithRfid = (clone $studentsQuery)->whereNotNull('rfid_uid')->count();
        $rfidCoverage = $totalStudents > 0 ? round(($studentsWithRfid / $totalStudents) * 100) : 0;

        // Distribusi Penguasaan Siswa milik akun ini
        $menguasai = (clone $studentsQuery)->where('mastery_status', 'menguasai')->count();
        $cukup     = (clone $studentsQuery)->where('mastery_status', 'cukup')->count();
        $belum     = (clone $studentsQuery)->where('mastery_status', 'belum')->count();

        $pctMenguasai = $totalStudents > 0 ? round(($menguasai / $totalStudents) * 100) : 0;
        $pctCukup     = $totalStudents > 0 ? round(($cukup / $totalStudents) * 100) : 0;
        $pctBelum     = $totalStudents > 0 ? max(0, 100 - $pctMenguasai - $pctCukup) : 0;

        // Hitung Soal per Kategori milik akun yang sedang login (case-insensitive & fleksibel)
        $categoryModels = Category::withCount([
            'questions' => function ($q) use ($hasQuestionUserId, $userId) {
                if ($hasQuestionUserId) {
                    $q->where('user_id', $userId);
                }
            },
        ])->get();

        $catCounts = [
            'pengenalan' => 0,
            'swara'      => 0,
            'ngalagena'  => 0,
            'campur'     => 0,
        ];

        foreach ($categoryModels as $cat) {
            $nameLower = strtolower(trim((string) $cat->name));
            $cnt = (int) ($cat->questions_count ?? 0);

            if (str_contains($nameLower, 'pengenalan')) {
                $catCounts['pengenalan'] += $cnt;
            } elseif (str_contains($nameLower, 'swara')) {
                $catCounts['swara'] += $cnt;
            } elseif (str_contains($nameLower, 'ngalagena')) {
                $catCounts['ngalagena'] += $cnt;
            } elseif (str_contains($nameLower, 'campur') || str_contains($nameLower, 'rarangken')) {
                $catCounts['campur'] += $cnt;
            }
        }

        if ($hasQuestionUserId) {
            $questionsMap = Question::with('category')
                ->where('user_id', $userId)
                ->get()
                ->keyBy('id');

            $totalQuestions = Question::where('user_id', $userId)->count();
        } else {
            $questionsMap = Question::with('category')->get()->keyBy('id');
            $totalQuestions = Question::count();
        }

        // Sesi & Log milik siswa di kelas akun ini
        $ownedSessionIds = $ownedStudentIds->isNotEmpty()
            ? LearningSession::whereIn('student_id', $ownedStudentIds)->pluck('id')->filter()->values()
            : collect();

        $allLogs = $ownedSessionIds->isNotEmpty()
            ? CardActivityLog::whereIn('learning_session_id', $ownedSessionIds)->get()
            : collect();

        $totalLogsCount = $allLogs->count();
        $allCards = $totalLogsCount > 0 ? RfidCard::all() : collect();

        $swaraLogs = $allLogs->filter(function ($log) use ($questionsMap) {
            $question = $questionsMap->get($log->question_id);
            $catName = strtolower((string) ($question?->category?->name ?? ''));
            return str_contains($catName, 'swara');
        });

        $ngalagenaLogs = $allLogs->filter(function ($log) use ($questionsMap) {
            $question = $questionsMap->get($log->question_id);
            $catName = strtolower((string) ($question?->category?->name ?? ''));
            return str_contains($catName, 'ngalagena') || str_contains($catName, 'pengenalan');
        });

        $rarangkenLogs = $allLogs->filter(function ($log) use ($questionsMap, $allCards) {
            $question = $questionsMap->get($log->question_id);
            $catName = strtolower((string) ($question?->category?->name ?? ''));
            if (str_contains($catName, 'campur') || str_contains($catName, 'rarangken')) {
                return true;
            }
            $rawUids = array_filter(array_map('trim', explode(',', (string) $log->card_uid)));
            foreach ($rawUids as $uid) {
                $upper = mb_strtoupper($uid, 'UTF-8');
                $card = $allCards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);
                if ($card && strtolower((string) $card->type) === 'rarangken') {
                    return true;
                }
            }
            return false;
        });

        $accSwara = $swaraLogs->count() > 0
            ? (int) round(($swaraLogs->where('is_correct', true)->count() / $swaraLogs->count()) * 100)
            : 0;
        $accNgalagena = $ngalagenaLogs->count() > 0
            ? (int) round(($ngalagenaLogs->where('is_correct', true)->count() / $ngalagenaLogs->count()) * 100)
            : 0;
        $accRarangken = $rarangkenLogs->count() > 0
            ? (int) round(($rarangkenLogs->where('is_correct', true)->count() / $rarangkenLogs->count()) * 100)
            : 0;

        $overallAccuracy = $totalLogsCount > 0
            ? round(($allLogs->where('is_correct', true)->count() / $totalLogsCount) * 100, 1)
            : 0;

        // 2. 4 Sesi Terbaru milik siswa di kelas akun ini
        $recentSessions = $ownedStudentIds->isNotEmpty()
            ? LearningSession::with(['student.classRoom'])
                ->whereIn('student_id', $ownedStudentIds)
                ->whereIn('status', ['completed', 'active'])
                ->orderByDesc('updated_at')
                ->take(4)
                ->get()
                ->map(function (LearningSession $session) use ($questionsMap) {
                    $name = $session->student->name ?? 'Siswa';
                    $parts = preg_split('/\s+/', trim($name));
                    $initials = strtoupper(
                        mb_substr($parts[0] ?? 'S', 0, 1) .
                        (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')
                    );

                    $qIds = is_array($session->question_ids)
                        ? $session->question_ids
                        : (json_decode($session->question_ids ?? '[]', true) ?: []);
                    $firstQ = ! empty($qIds) ? $questionsMap->get($qIds[0]) : null;
                    $wordDisplay = $firstQ?->word_target ?? $firstQ?->title ?? '-';
                    if (count($qIds) > 1) {
                        $wordDisplay .= ' (+' . (count($qIds) - 1) . ' soal)';
                    }

                    $sessionLogs = CardActivityLog::where('learning_session_id', $session->id)->get();
                    $benar = $sessionLogs->where('is_correct', true)->count();
                    $total = $sessionLogs->count();
                    $scorePct = $total > 0 ? (int) round(($benar / $total) * 100) : (int) ($session->score ?? 0);

                    $durationLabel = null;
                    if ($session->started_at && $session->ended_at) {
                        $secs = max(1, Carbon::parse($session->started_at)->diffInSeconds(Carbon::parse($session->ended_at)));
                        $durationLabel = $secs >= 60
                            ? floor($secs / 60) . 'm ' . ($secs % 60) . 's'
                            : $secs . 's';
                    } elseif (! empty($session->duration_seconds)) {
                        $durationLabel = "{$session->duration_seconds}s";
                    }

                    $statusLabel = $session->status === 'active'
                        ? 'Berlangsung'
                        : ($scorePct >= 80 ? 'Menguasai' : ($scorePct >= 50 ? 'Cukup Menguasai' : 'Belum Menguasai'));

                    $rawTimestamp = $session->ended_at ?? $session->updated_at ?? $session->created_at;
                    $timestamp = $rawTimestamp ? Carbon::parse($rawTimestamp) : now();
                    $timeText = $timestamp->isToday()
                        ? 'Hari ini, ' . $timestamp->format('H:i') . ' WIB'
                        : ($timestamp->isYesterday()
                            ? 'Kemarin, ' . $timestamp->format('H:i') . ' WIB'
                            : $timestamp->format('d M, H:i') . ' WIB');

                    return [
                        'id'        => $session->id,
                        'initials'  => $initials,
                        'name'      => $name,
                        'class'     => $session->student->classRoom->name ?? '-',
                        'mode'      => strtoupper($session->mode ?? 'LATIHAN'),
                        'time'      => $timeText,
                        'word'      => $wordDisplay,
                        'aksara'    => $firstQ?->sundanese_text ?? '',
                        'score_pct' => $scorePct,
                        'score'     => "{$scorePct}% ({$benar}/{$total})",
                        'duration'  => $durationLabel,
                        'status'    => $statusLabel,
                    ];
                })
            : collect();

        // 3. Siswa yang Perlu Latihan milik akun ini
        $remedialStudents = $ownedClassIds->isNotEmpty()
            ? Student::with('classRoom')
                ->whereIn('class_room_id', $ownedClassIds)
                ->whereIn('mastery_status', ['belum', 'cukup'])
                ->orderByRaw("CASE WHEN mastery_status = 'belum' THEN 0 ELSE 1 END")
                ->orderByDesc('updated_at')
                ->take(4)
                ->get()
                ->map(function (Student $student) {
                    $parts = preg_split('/\s+/', trim($student->name));
                    $initials = strtoupper(
                        mb_substr($parts[0] ?? 'S', 0, 1) .
                        (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')
                    );

                    return [
                        'id'             => $student->id,
                        'initials'       => $initials,
                        'name'           => $student->name,
                        'class'          => 'Kelas ' . ($student->classRoom->name ?? '-'),
                        'mastery_status' => $student->mastery_status,
                        'status_label'   => $student->mastery_status === 'cukup' ? 'Cukup' : 'Belum',
                        'focus'          => $student->weakness_focus ?: 'Pengenalan & Ngalagena',
                    ];
                })
            : collect();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'classes' => [
                    'total' => $classes->count(),
                    'list'  => $classes->pluck('name'),
                    'year'  => $classes->first()->academic_year ?? '2026/2027',
                ],
                'students' => [
                    'total'         => $totalStudents,
                    'rfid_coverage' => $rfidCoverage,
                    'menguasai'     => ['count' => $menguasai, 'pct' => $pctMenguasai],
                    'cukup'         => ['count' => $cukup,     'pct' => $pctCukup],
                    'belum'         => ['count' => $belum,     'pct' => $pctBelum],
                ],
                'questions' => [
                    'total'      => $totalQuestions,
                    'pengenalan' => $catCounts['pengenalan'],
                    'swara'      => $catCounts['swara'],
                    'ngalagena'  => $catCounts['ngalagena'],
                    'campur'     => $catCounts['campur'],
                ],
                'category_mastery' => [
                    'swara'            => $accSwara,
                    'ngalagena'        => $accNgalagena,
                    'rarangken'        => $accRarangken,
                    'total_logs'       => $totalLogsCount,
                    'overall_accuracy' => $overallAccuracy,
                ],
                'total_card_logs'   => $totalLogsCount,
                'recent_sessions'   => $recentSessions,
                'remedial_students' => $remedialStudents,
            ],
        ]);
    }
}