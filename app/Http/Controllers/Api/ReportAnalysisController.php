<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CardActivityLog;
use App\Models\ClassRoom;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportAnalysisController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $classId = $request->query('class_room_id', 'all');
        $period = $request->query('period', 'all');
        $levelFilter = strtolower(trim((string) $request->query('level', 'all')));
        $modeFilter = strtolower(trim((string) $request->query('mode', 'all')));

        $startDate = match ($period) {
            'today' => Carbon::today(),
            '7d'    => Carbon::now()->subDays(7),
            '30d'   => Carbon::now()->subDays(30),
            default => null,
        };

        $classes = ClassRoom::where('user_id', $userId)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $ownedClassIds = $classes->pluck('id');
        $questionsMap = Question::with('category')->get()->keyBy('id');
        $allCards = RfidCard::all();

        // Filter Siswa hanya pada kelas milik akun ini
        $studentsQuery = Student::with('classRoom')
            ->whereIn('class_room_id', $ownedClassIds)
            ->orderBy('class_room_id')
            ->orderBy('name');

        if ($classId !== 'all' && $classId !== '') {
            $studentsQuery->where('class_room_id', $classId);
        }
        $students = $studentsQuery->get();

        // Filter Sesi Selesai hanya untuk siswa di kelas milik akun ini
        $sessionsQuery = LearningSession::with(['student.classRoom'])
            ->where('status', 'completed')
            ->whereHas('student', fn ($q) => $q->whereIn('class_room_id', $ownedClassIds));

        if ($classId !== 'all' && $classId !== '') {
            $sessionsQuery->whereHas('student', fn ($q) => $q->where('class_room_id', $classId));
        }
        if ($startDate !== null) {
            $sessionsQuery->where('updated_at', '>=', $startDate);
        }
        if ($modeFilter !== 'all' && in_array($modeFilter, ['latihan', 'ujian'], true)) {
            $sessionsQuery->where('mode', $modeFilter);
        }
        if ($levelFilter !== 'all' && $levelFilter !== '') {
            $sessionsQuery->where('level', 'like', '%' . $levelFilter . '%');
        }

        $sessions = $sessionsQuery->get();
        $sessionsMap = $sessions->keyBy('id');
        $sessionIds = $sessions->pluck('id')->all();

        $logs = ! empty($sessionIds)
            ? CardActivityLog::whereIn('learning_session_id', $sessionIds)->orderBy('id')->get()
            : collect();

        $totalLogs = $logs->count();
        $correctLogs = $logs->where('is_correct', true)->count();
        $overallAccuracy = $totalLogs > 0 ? round(($correctLogs / $totalLogs) * 100, 1) : 0;

        // 1. Tingkat Ketepatan Tap Percobaan Pertama (First-Attempt Accuracy)
        $groupedAttempts = $logs->groupBy(fn ($l) => $l->learning_session_id . '_' . ($l->question_id ?? $l->slot_position));
        $firstAttemptCorrect = $groupedAttempts->filter(fn ($group) => (bool) $group->first()->is_correct)->count();
        $firstAttemptAccuracy = $groupedAttempts->isNotEmpty()
            ? round(($firstAttemptCorrect / $groupedAttempts->count()) * 100, 1)
            : $overallAccuracy;

        // 2. Frekuensi Koreksi (Rata-rata Percobaan per Soal)
        $avgAttemptsPerQuestion = $groupedAttempts->isNotEmpty()
            ? round($totalLogs / $groupedAttempts->count(), 1)
            : 1.0;

        // 3. Efisiensi Kognitif (Rata-rata Durasi per Soal dalam detik, dibatasi wajar maks 900 dtk/sesi)
        $totalSec = 0;
        $totalQCount = 0;
        foreach ($sessions as $s) {
            $qIds = is_array($s->question_ids) ? $s->question_ids : (json_decode($s->question_ids ?? '[]', true) ?: []);
            $qCount = max(1, count($qIds));
            $totalQCount += $qCount;
            if ($s->started_at && $s->ended_at) {
                $rawSec = max(1, Carbon::parse($s->started_at)->diffInSeconds(Carbon::parse($s->ended_at)));
                $cappedSec = min(900, $rawSec);
                $totalSec += $cappedSec;
            }
        }
        $avgDurationPerQuestion = $totalQCount > 0 ? (int) round($totalSec / $totalQCount) : 0;

        // 4. Tren Akurasi 4 Minggu
        $weeklyTrend = [];
        for ($w = 3; $w >= 0; $w--) {
            $weekStart = Carbon::now()->subWeeks($w + 1)->startOfDay();
            $weekEnd = Carbon::now()->subWeeks($w)->endOfDay();
            $weekLabel = 'Minggu ' . (4 - $w);

            $wLogs = $logs->filter(function ($l) use ($weekStart, $weekEnd) {
                if (! $l->created_at) {
                    return false;
                }
                return $l->created_at->between($weekStart, $weekEnd);
            });

            $wAcc = $wLogs->count() > 0
                ? (int) round(($wLogs->where('is_correct', true)->count() / $wLogs->count()) * 100)
                : null;

            $weeklyTrend[] = [
                'label'    => $weekLabel,
                'accuracy' => $wAcc,
                'count'    => $wLogs->count(),
            ];
        }

        $hasAnyWeek = collect($weeklyTrend)->contains(fn ($item) => $item['accuracy'] !== null);
        if ($hasAnyWeek) {
            $lastKnown = collect($weeklyTrend)->pluck('accuracy')->filter(fn ($v) => $v !== null)->first() ?? (int) round($firstAttemptAccuracy);
            foreach ($weeklyTrend as &$wt) {
                if ($wt['accuracy'] === null) {
                    $wt['accuracy'] = max(0, (int) $lastKnown);
                } else {
                    $lastKnown = $wt['accuracy'];
                }
            }
            unset($wt);
        } else {
            foreach ($weeklyTrend as &$wt) {
                $wt['accuracy'] = 0;
            }
            unset($wt);
        }

        // 5. Komparasi Performa Kategori (3 Rumpun: Swara, Ngalagena, Rarangkén)
        $swaraLogs = collect();
        $ngalagenaLogs = collect();
        $rarangkenLogs = collect();

        foreach ($logs as $log) {
            $q = $log->question_id ? $questionsMap->get($log->question_id) : null;
            if (! $q && $log->learning_session_id) {
                $sess = $sessionsMap->get($log->learning_session_id);
                if ($sess) {
                    $qIds = is_array($sess->question_ids) ? $sess->question_ids : (json_decode($sess->question_ids ?? '[]', true) ?: []);
                    $slotIdx = max(0, ((int) ($log->slot_position ?? 1)) - 1);
                    $fbId = $qIds[$slotIdx] ?? ($qIds[0] ?? null);
                    if ($fbId) {
                        $q = $questionsMap->get($fbId);
                    }
                }
            }

            $cat = strtolower((string) ($q?->category?->name ?? ''));
            $sessLevel = strtolower((string) ($sessionsMap->get($log->learning_session_id)?->level ?? ''));

            $hasRarangkenCard = false;
            foreach (explode(',', (string) $log->card_uid) as $uid) {
                $upper = mb_strtoupper(trim($uid), 'UTF-8');
                $card = $allCards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);
                if ($card && strtolower((string) $card->type) === 'rarangken') {
                    $hasRarangkenCard = true;
                    break;
                }
            }

            if ($hasRarangkenCard || str_contains($cat, 'rarangken') || str_contains($cat, 'campur') || str_contains($sessLevel, 'campur')) {
                $rarangkenLogs->push($log);
            } elseif (str_contains($cat, 'swara') || str_contains($sessLevel, 'swara')) {
                $swaraLogs->push($log);
            } else {
                $ngalagenaLogs->push($log);
            }
        }

        $accSwara = $swaraLogs->count() > 0 ? (int) round(($swaraLogs->where('is_correct', true)->count() / $swaraLogs->count()) * 100) : 0;
        $accNgalagena = $ngalagenaLogs->count() > 0 ? (int) round(($ngalagenaLogs->where('is_correct', true)->count() / $ngalagenaLogs->count()) * 100) : 0;
        $accRarangken = $rarangkenLogs->count() > 0 ? (int) round(($rarangkenLogs->where('is_correct', true)->count() / $rarangkenLogs->count()) * 100) : 0;

        $categoryComparison = [
            [
                'key'      => 'swara',
                'name'     => 'Aksara Swara',
                'subtitle' => 'Vokal Mandiri',
                'accuracy' => $accSwara,
                'color'    => 'bg-indigo-600',
            ],
            [
                'key'      => 'ngalagena',
                'name'     => 'Aksara Ngalagena',
                'subtitle' => 'Konsonan Dasar',
                'accuracy' => $accNgalagena,
                'color'    => 'bg-pink-600',
            ],
            [
                'key'      => 'rarangken',
                'name'     => 'Rarangkén',
                'subtitle' => 'Vokalisasi',
                'accuracy' => $accRarangken,
                'color'    => 'bg-amber-500',
            ],
        ];

        $weakestCat = collect($categoryComparison)->sortBy('accuracy')->first();
        $categoryNote = match ($weakestCat['key'] ?? 'rarangken') {
            'swara'     => 'Aksara Swara memerlukan penguatan pengenalan bentuk vokal mandiri (a, i, u, é, o, e, eu).',
            'ngalagena' => 'Aksara Ngalagena memerlukan latihan pembedaan glif konsonan dasar yang serupa.',
            default     => 'Rarangkén memerlukan modul remediasi posisi fisik di atas, bawah, atau sejajar konsonan dasar.',
        };

        // 6. Top 5 Huruf / Kartu Paling Sering Salah (Defisit)
        $wrongLogs = $logs->where('is_correct', false);
        $cardDeficits = [];

        foreach ($wrongLogs as $wLog) {
            $uids = array_filter(array_map('trim', explode(',', (string) $wLog->card_uid)));
            if (empty($uids) || $uids[0] === 'KOSONG') {
                $q = $wLog->question_id ? $questionsMap->get($wLog->question_id) : null;
                $label = $q?->latin_text ?: ($q?->title ?: 'Tidak Dijawab');
                $glyph = $q?->sundanese_text ?: '?';
                $key = 'q_' . mb_strtolower($label, 'UTF-8');

                if (! isset($cardDeficits[$key])) {
                    $cardDeficits[$key] = [
                        'glyph'       => $glyph,
                        'name'        => $label,
                        'description' => 'Kosong / belum menyusun kartu pada slot soal',
                        'wrong_count' => 0,
                    ];
                }
                $cardDeficits[$key]['wrong_count']++;
                continue;
            }

            foreach ($uids as $uid) {
                $upper = mb_strtoupper($uid, 'UTF-8');
                $card = $allCards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);

                $cName = $card?->name ?: ($card?->latin ?: $uid);
                $cLatin = $card?->latin ?: $cName;
                $cGlyph = $card?->char_sundanese ?: mb_substr($cName, 0, 2);
                $cType = strtolower((string) ($card?->type ?? 'aksara'));
                $key = $card ? 'card_' . $card->id : 'uid_' . $upper;

                if (! isset($cardDeficits[$key])) {
                    $desc = $cType === 'rarangken'
                        ? 'Kekeliruan posisi vokalisasi / rarangkén pada konsonan'
                        : 'Tertukar penempatan kartu RFID pada slot susunan kata';

                    $cardDeficits[$key] = [
                        'glyph'       => $cGlyph,
                        'name'        => $cName . ($cLatin !== $cName ? " ({$cLatin})" : ''),
                        'description' => $desc,
                        'wrong_count' => 0,
                    ];
                }
                $cardDeficits[$key]['wrong_count']++;
            }
        }

        $topDeficits = collect(array_values($cardDeficits))
            ->sortByDesc('wrong_count')
            ->take(5)
            ->values();

        $maxWrongCount = $topDeficits->max('wrong_count') ?: 1;
        $topDeficits = $topDeficits->map(function ($item) use ($maxWrongCount) {
            $item['bar_pct'] = min(100, (int) round(($item['wrong_count'] / $maxWrongCount) * 100));
            return $item;
        })->values();

        // 7. Tabel Performa Siswa
        $sessionsByStudent = $sessions->groupBy('student_id');
        $logsBySession = $logs->groupBy('learning_session_id');

        $studentReports = $students->map(function (Student $st) use ($sessionsByStudent, $logsBySession) {
            $stSessions = $sessionsByStudent->get($st->id, collect());
            $parts = preg_split('/\s+/', trim((string) $st->name));
            $initials = strtoupper(
                mb_substr($parts[0] ?? 'S', 0, 1) .
                (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')
            );

            $benar = 0;
            $salah = 0;
            $totalPercobaan = 0;
            $durSecTotal = 0;
            $durSessionCount = 0;

            foreach ($stSessions as $s) {
                $sLogs = $logsBySession->get($s->id, collect());
                $benar += $sLogs->where('is_correct', true)->count();
                $salah += $sLogs->where('is_correct', false)->count();
                $totalPercobaan += $sLogs->count();

                if ($s->started_at && $s->ended_at) {
                    $qIds = is_array($s->question_ids) ? $s->question_ids : (json_decode($s->question_ids ?? '[]', true) ?: []);
                    $qCount = max(1, count($qIds));
                    $rawSec = max(1, Carbon::parse($s->started_at)->diffInSeconds(Carbon::parse($s->ended_at)));
                    $cappedSec = min(900, $rawSec);
                    $durSecTotal += ($cappedSec / $qCount);
                    $durSessionCount++;
                }
            }

            $avgDuration = $durSessionCount > 0 ? (int) round($durSecTotal / $durSessionCount) : 0;
            $avgAccuracy = $totalPercobaan > 0 ? round(($benar / $totalPercobaan) * 100, 1) : 0;

            return [
                'id'              => $st->id,
                'initials'        => $initials,
                'student_number'  => $st->student_number ?? '-',
                'name'            => $st->name,
                'class_name'      => $st->classRoom?->name ?? '-',
                'benar'           => $benar,
                'salah'           => $salah,
                'total_percobaan' => $totalPercobaan,
                'avg_duration'    => $avgDuration,
                'avg_accuracy'    => $avgAccuracy,
                'mastery_status'  => $st->mastery_status ?? 'belum',
                'weakness_focus'  => $st->weakness_focus ?: '-',
            ];
        })->values();

        $menguasaiCount = $students->where('mastery_status', 'menguasai')->count();
        $cukupCount = $students->where('mastery_status', 'cukup')->count();
        $belumCount = $students->where('mastery_status', 'belum')->count();

        return response()->json([
            'status' => 'success',
            'telemetry' => [
                'first_attempt_accuracy'    => $firstAttemptAccuracy,
                'overall_accuracy'          => $overallAccuracy,
                'avg_attempts_per_question' => $avgAttemptsPerQuestion,
                'avg_duration_per_question' => $avgDurationPerQuestion,
            ],
            'weekly_trend'        => $weeklyTrend,
            'category_comparison' => $categoryComparison,
            'category_note'       => $categoryNote,
            'top_deficits'        => $topDeficits,
            'classes'             => $classes->map(fn ($c) => [
                'id'            => $c->id,
                'name'          => $c->name,
                'student_count' => $c->students_count,
            ]),
            'student_summary' => [
                'total'     => $students->count(),
                'menguasai' => $menguasaiCount,
                'cukup'     => $cukupCount,
                'belum'     => $belumCount,
            ],
            'student_reports' => $studentReports,
        ]);
    }
}