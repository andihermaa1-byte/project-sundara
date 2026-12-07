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
use App\Services\RandomForestKnowledgeTracingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SessionController extends Controller
{
    private ?Collection $cachedStudentIds = null;

    private function ownedClassIds(Request $request): Collection
    {
        $userId = $request->user()?->id;
        if (! $userId) {
            return collect();
        }

        return ClassRoom::where('user_id', $userId)->pluck('id');
    }

    private function ownedStudentIds(Request $request): Collection
    {
        if ($this->cachedStudentIds !== null) {
            return $this->cachedStudentIds;
        }

        $classIds = $this->ownedClassIds($request);
        if ($classIds->isEmpty()) {
            return $this->cachedStudentIds = collect();
        }

        return $this->cachedStudentIds = Student::whereIn('class_room_id', $classIds)->pluck('id');
    }

    private function ownedQuestionsQuery(Request $request)
    {
        $query = Question::query();
        $userId = $request->user()?->id;
        if ($userId && Schema::hasColumn('questions', 'user_id')) {
            $query->where('user_id', $userId);
        }

        return $query;
    }

    public function current(Request $request): JsonResponse
    {
        $studentIds = $this->ownedStudentIds($request);

        $session = LearningSession::with('student.classRoom')
            ->whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            $recentCompleted = LearningSession::with('student.classRoom')
                ->whereIn('student_id', $studentIds)
                ->where('status', 'completed')
                ->whereNotNull('ended_at')
                ->orderByDesc('ended_at')
                ->first();

            return response()->json([
                'has_active_session' => false,
                'session'            => null,
                'recently_completed' => $recentCompleted
                    ? $this->formatCompletedSummary($recentCompleted)
                    : null,
            ]);
        }

        return response()->json([
            'has_active_session' => true,
            'session'            => $this->formatSessionPayload($session),
            'recently_completed' => null,
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $studentIds = $this->ownedStudentIds($request);

        $validated = $request->validate([
            'student_id'      => ['required', 'integer', 'exists:students,id'],
            'mode'            => ['required', 'in:belajar,latihan,ujian'],
            'level'           => ['nullable', 'string', 'max:100'],
            'total_questions' => ['nullable', 'integer', 'min:1', 'max:50'],
            'instruction'     => ['nullable', 'string', 'max:500'],
            'question_ids'    => ['nullable', 'array'],
            'question_ids.*'  => ['integer', 'exists:questions,id'],
        ]);

        if (! $studentIds->contains((int) $validated['student_id'])) {
            return response()->json([
                'message' => 'Siswa tidak ditemukan dalam kelas milik akun Anda.',
            ], 403);
        }

        $previousActive = LearningSession::whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->get();
        foreach ($previousActive as $prev) {
            $this->finalizeAndSyncSession($prev);
        }

        $student = Student::with('classRoom')->findOrFail($validated['student_id']);
        $dbMode = $validated['mode'] === 'ujian' ? 'ujian' : 'latihan';
        $requestedTotal = (int) ($validated['total_questions'] ?? 10);

        if ($dbMode === 'latihan') {
            $mastery = strtolower((string) ($student->mastery_status ?? 'belum'));
            $selectedLevel = match ($mastery) {
                'menguasai'                => 'Campur',
                'cukup', 'cukup menguasai' => 'Ngalagena',
                default                    => 'Pengenalan',
            };
        } else {
            $selectedLevel = trim((string) ($validated['level'] ?? 'Ngalagena'));
        }

        if (! empty($validated['question_ids'])) {
            $questionIds = $this->ownedQuestionsQuery($request)
                ->whereIn('id', array_map('intval', $validated['question_ids']))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } else {
            $questionIds = $this->resolveQuestionIdsForSession($request, $dbMode, $selectedLevel, $requestedTotal);
        }

        if (empty($questionIds)) {
            return response()->json([
                'message' => 'Bank soal milik akun Anda masih kosong. Tambahkan soal terlebih dahulu di menu Bank Soal.',
            ], 422);
        }

        $session = LearningSession::create([
            'session_code'           => 'SNDR-' . strtoupper(Str::random(6)),
            'student_id'             => $student->id,
            'mode'                   => $dbMode,
            'level'                  => strtolower($selectedLevel),
            'total_questions'        => count($questionIds),
            'current_question_index' => 0,
            'question_ids'           => $questionIds,
            'board_slots_state'      => [
                'current_slot_index'  => 0,
                'placed_cards'        => [],
                'answers_by_question' => [],
                'instruction'         => $validated['instruction'] ?? null,
                'level_label'         => $selectedLevel,
            ],
            'status'                 => 'active',
            'started_at'             => now(),
        ]);

        $session->load('student.classRoom');

        return response()->json([
            'message'            => 'Sesi pembelajaran berhasil dimulai.',
            'has_active_session' => true,
            'session'            => $this->formatSessionPayload($session),
        ], 201);
    }

    private function resolveQuestionIdsForSession(Request $request, string $mode, string $levelLabel, int $limit): array
    {
        $query = $this->ownedQuestionsQuery($request);

        if ($levelLabel !== '' && ! in_array(strtolower($levelLabel), ['campur', 'semua', 'auto'], true)) {
            $matchedCategoryIds = Category::where('name', 'like', '%' . $levelLabel . '%')
                ->pluck('id');

            if ($matchedCategoryIds->isNotEmpty()) {
                $query->whereIn('category_id', $matchedCategoryIds);
            }
        }

        $ids = ($mode === 'ujian' ? $query->inRandomOrder() : $query->orderBy('id'))
            ->limit($limit)
            ->pluck('id')
            ->all();

        if (empty($ids)) {
            $ids = ($mode === 'ujian' ? $this->ownedQuestionsQuery($request)->inRandomOrder() : $this->ownedQuestionsQuery($request)->orderBy('id'))
                ->limit($limit)
                ->pluck('id')
                ->all();
        }

        return array_values(array_map('intval', $ids));
    }

    public function navigate(Request $request): JsonResponse
    {
        $studentIds = $this->ownedStudentIds($request);

        $validated = $request->validate([
            'direction'    => ['required', 'in:next,prev,jump'],
            'target_index' => ['nullable', 'integer', 'min:0'],
        ]);

        $session = LearningSession::with('student.classRoom')
            ->whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return response()->json(['message' => 'Tidak ada sesi aktif.'], 404);
        }

        $questionIds = $this->extractQuestionIds($session);
        $totalQuestions = max(1, count($questionIds));
        $currentIndex = (int) ($session->current_question_index ?? 0);
        $state = $this->extractBoardState($session);

        $currentKey = (string) $currentIndex;
        if (! isset($state['answers_by_question'][$currentKey]) && ! empty($state['placed_cards'])) {
            $state['answers_by_question'][$currentKey] = $state['placed_cards'];
        }

        if ($validated['direction'] === 'next') {
            $nextIndex = $currentIndex + 1;

            if ($nextIndex >= $totalQuestions) {
                $session->update([
                    'board_slots_state' => $state,
                ]);
                $completedSession = $this->finalizeAndSyncSession($session);

                return response()->json([
                    'message'            => 'Seluruh soal selesai. Sesi berakhir.',
                    'has_active_session' => false,
                    'session'            => null,
                    'recently_completed' => $this->formatCompletedSummary($completedSession),
                ]);
            }

            $targetPlaced = array_values((array) ($state['answers_by_question'][(string) $nextIndex] ?? []));
            $state['current_slot_index'] = count($targetPlaced);
            $state['placed_cards'] = $targetPlaced;

            $session->update([
                'current_question_index' => $nextIndex,
                'board_slots_state'      => $state,
            ]);
        } elseif ($validated['direction'] === 'prev') {
            $prevIndex = max(0, $currentIndex - 1);
            $targetPlaced = array_values((array) ($state['answers_by_question'][(string) $prevIndex] ?? []));
            $state['current_slot_index'] = count($targetPlaced);
            $state['placed_cards'] = $targetPlaced;

            $session->update([
                'current_question_index' => $prevIndex,
                'board_slots_state'      => $state,
            ]);
        } elseif ($validated['direction'] === 'jump' && isset($validated['target_index'])) {
            $jumpIndex = min(max(0, (int) $validated['target_index']), $totalQuestions - 1);
            $targetPlaced = array_values((array) ($state['answers_by_question'][(string) $jumpIndex] ?? []));
            $state['current_slot_index'] = count($targetPlaced);
            $state['placed_cards'] = $targetPlaced;

            $session->update([
                'current_question_index' => $jumpIndex,
                'board_slots_state'      => $state,
            ]);
        }

        return response()->json([
            'message'            => 'Berhasil berpindah soal.',
            'has_active_session' => true,
            'session'            => $this->formatSessionPayload($session->fresh('student.classRoom')),
        ]);
    }

    public function resetBoard(Request $request): JsonResponse
    {
        $studentIds = $this->ownedStudentIds($request);

        $session = LearningSession::with('student.classRoom')
            ->whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return response()->json(['message' => 'Tidak ada sesi aktif.'], 404);
        }

        $currentIndex = (int) ($session->current_question_index ?? 0);
        $state = $this->extractBoardState($session);
        $state['current_slot_index'] = 0;
        $state['placed_cards'] = [];
        $state['answers_by_question'][(string) $currentIndex] = [];

        $session->update([
            'board_slots_state' => $state,
        ]);

        return response()->json([
            'message'            => 'Susunan papan berhasil di-reset.',
            'has_active_session' => true,
            'session'            => $this->formatSessionPayload($session->fresh('student.classRoom')),
        ]);
    }

    public function finish(Request $request): JsonResponse
    {
        $studentIds = $this->ownedStudentIds($request);

        $session = LearningSession::with('student.classRoom')
            ->whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return response()->json(['message' => 'Tidak ada sesi aktif untuk diakhiri.'], 404);
        }

        $completedSession = $this->finalizeAndSyncSession($session);

        return response()->json([
            'message'            => 'Sesi pembelajaran berhasil diakhiri.',
            'has_active_session' => false,
            'session'            => null,
            'recently_completed' => $this->formatCompletedSummary($completedSession),
        ]);
    }

    private function finalizeAndSyncSession(LearningSession $session): LearningSession
    {
        $state = $this->extractBoardState($session);
        $currentKey = (string) ($session->current_question_index ?? 0);
        if (! isset($state['answers_by_question'][$currentKey]) && ! empty($state['placed_cards'])) {
            $state['answers_by_question'][$currentKey] = $state['placed_cards'];
        }

        $questionIds = $this->extractQuestionIds($session);
        $allCards = RfidCard::all();
        $isExamMode = ($session->mode === 'ujian');
        $weakCategories = [];

        if ($isExamMode) {
            CardActivityLog::where('learning_session_id', $session->id)->delete();

            $benar = 0;
            $salah = 0;

            $questionsById = ! empty($questionIds)
                ? Question::with('category')->whereIn('id', $questionIds)->get()->keyBy('id')
                : collect();

            foreach ($questionIds as $qIdx => $qId) {
                $question = $questionsById->get($qId);
                if (! $question) {
                    continue;
                }

                $rawSeq = is_array($question->rfid_sequence)
                    ? $question->rfid_sequence
                    : (json_decode($question->rfid_sequence ?? '[]', true) ?: []);
                $expectedSeq = array_values(array_map(
                    fn ($item) => is_array($item) ? (string) ($item['uid'] ?? $item['base'] ?? '') : (string) $item,
                    $rawSeq
                ));

                $studentAns = array_values((array) ($state['answers_by_question'][(string) $qIdx] ?? []));

                $normExpected = $this->normalizeCodeList($expectedSeq, $allCards);
                $normStudent = $this->normalizeCodeList($studentAns, $allCards);

                $isQuestionCorrect = ! empty($normExpected) && ($normExpected === $normStudent);

                if ($isQuestionCorrect) {
                    $benar++;
                } else {
                    $salah++;
                    if ($question->category?->name) {
                        $weakCategories[] = $question->category->name;
                    }
                }

                $studentGlyphs = implode('', array_column(
                    $this->groupExamPlacedCards($studentAns, $allCards),
                    'glyph'
                ));

                CardActivityLog::create([
                    'learning_session_id' => $session->id,
                    'question_id'         => $question->id,
                    'slot_position'       => $qIdx + 1,
                    'card_uid'            => ! empty($studentAns) ? implode(',', $studentAns) : 'KOSONG',
                    'is_correct'          => $isQuestionCorrect,
                    'evaluation_status'   => $isQuestionCorrect ? 'correct' : 'wrong',
                    'notes'               => sprintf(
                        '[Hasil Ujian] Soal %d (%s): %s — Jawaban siswa: %s',
                        $qIdx + 1,
                        $question->latin_text ?: $question->title,
                        $isQuestionCorrect ? 'BENAR' : 'SALAH',
                        $studentGlyphs !== '' ? $studentGlyphs : '(Tidak dijawab)'
                    ),
                ]);
            }

            $totalEval = max(1, $benar + $salah);
            $accuracy = (int) round(($benar / $totalEval) * 100);
        } else {
            $allLogs = CardActivityLog::where('learning_session_id', $session->id)->get();
            $benar = $allLogs->where('is_correct', true)->count();
            $salah = $allLogs->where('is_correct', false)->count();
            $totalEval = $allLogs->count();
            $accuracy = $totalEval > 0 ? (int) round(($benar / $totalEval) * 100) : 0;

            $wrongQIds = $allLogs->where('is_correct', false)->pluck('question_id')->unique()->filter();
            if ($wrongQIds->isNotEmpty()) {
                $weakCategories = Question::with('category')
                    ->whereIn('id', $wrongQIds)
                    ->get()
                    ->pluck('category.name')
                    ->filter()
                    ->all();
            }
        }

        $session->update([
            'board_slots_state' => $state,
            'status'            => 'completed',
            'ended_at'          => now(),
        ]);

        if ($session->student_id) {
            try {
                $rfService = app(RandomForestKnowledgeTracingService::class);
                $rfResult = $rfService->runKnowledgeTracing('predict_all', (int) $session->student_id);
            } catch (\Throwable $e) {
                $rfResult = ['status' => 'error'];
            }

            if (($rfResult['status'] ?? '') !== 'success') {
                $student = Student::find($session->student_id);
                if ($student) {
                    $newMastery = 'belum';
                    if ($accuracy >= 80) {
                        $newMastery = 'menguasai';
                    } elseif ($accuracy >= 50) {
                        $newMastery = 'cukup';
                    }

                    $uniqueWeak = array_values(array_unique(array_filter($weakCategories)));
                    $weaknessText = $newMastery === 'menguasai'
                        ? null
                        : (! empty($uniqueWeak) ? implode(', ', $uniqueWeak) : ($state['level_label'] ?? null));

                    $student->update([
                        'mastery_status' => $newMastery,
                        'weakness_focus' => $weaknessText,
                    ]);
                }
            }
        }

        return $session->fresh('student.classRoom');
    }

    public function isCardRarangken(?RfidCard $card, string $fallbackCode = ''): bool
    {
        if ($card && strtolower((string) $card->type) === 'rarangken') {
            return true;
        }
        $upperCode = mb_strtoupper(trim((string) ($card?->uid ?: $fallbackCode)), 'UTF-8');
        $keywords = [
            'PAMEPET', 'PANEULEUNG', 'PANGHULU', 'PANYUKU', 'PANOLONG',
            'PANELAENG', 'PANELENG', 'PANÉLÉNG', 'PAMAEH', 'PAMAÉH',
            'PANYECEK', 'PANGLAYAR', 'PANGWISAD', 'PAMINGKAL', 'PANYAKRA', 'PANYIKU',
        ];
        foreach ($keywords as $kw) {
            if (str_contains($upperCode, $kw)) {
                return true;
            }
        }
        return false;
    }

    public function buildSyllableGroups(array $expectedSequence, $cardsCollection): array
    {
        $groups = [];

        foreach ($expectedSequence as $code) {
            $card = $this->matchCardFromCollection($code, $cardsCollection);
            $isRarangken = $this->isCardRarangken($card, (string) $code);

            if ($isRarangken && ! empty($groups)) {
                $lastIdx = count($groups) - 1;
                $groups[$lastIdx]['codes'][] = $code;
                $groups[$lastIdx]['rarangken'][] = [
                    'code'  => $code,
                    'char'  => $this->cleanRarangkenGlyph($card?->char_sundanese ?? ''),
                    'latin' => $card?->latin ?: ($card?->name ?: $code),
                ];
            } else {
                $groups[] = [
                    'base_code'  => $code,
                    'base_char'  => $card?->char_sundanese ?: ($card?->name ?: $code),
                    'base_latin' => $card?->latin ?: ($card?->name ?: $code),
                    'codes'      => [$code],
                    'rarangken'  => [],
                ];
            }
        }

        foreach ($groups as &$g) {
            $combinedGlyph = $g['base_char'];
            foreach ($g['rarangken'] as $r) {
                $combinedGlyph .= $r['char'];
            }
            $g['combined_glyph'] = $combinedGlyph;
        }
        unset($g);

        return $groups;
    }

    public function groupExamPlacedCards(array $placedSequence, $cardsCollection): array
    {
        $groups = [];

        foreach ($placedSequence as $pCode) {
            $pCard = $this->matchCardFromCollection($pCode, $cardsCollection);
            $isRarangken = $this->isCardRarangken($pCard, (string) $pCode);

            if ($isRarangken && ! empty($groups)) {
                $lastIdx = count($groups) - 1;
                $groups[$lastIdx]['codes'][] = $pCode;
                $groups[$lastIdx]['glyph'] .= $this->cleanRarangkenGlyph($pCard?->char_sundanese ?? '');
            } else {
                $baseGlyph = $pCard?->char_sundanese ?: ($pCard?->name ?: $pCode);
                if ($isRarangken) {
                    $baseGlyph = $this->cleanRarangkenGlyph($baseGlyph);
                }
                $groups[] = [
                    'codes' => [$pCode],
                    'glyph' => $baseGlyph,
                ];
            }
        }

        return $groups;
    }

    public function normalizeCodeList(array $codes, $cardsCollection): array
    {
        return array_values(array_map(function ($c) use ($cardsCollection) {
            $card = $this->matchCardFromCollection((string) $c, $cardsCollection);
            return $card ? (string) $card->id : mb_strtoupper(trim((string) $c), 'UTF-8');
        }, $codes));
    }

    public function cleanRarangkenGlyph(?string $glyph): string
    {
        return str_replace("\u{25CC}", '', (string) $glyph);
    }

    public function matchCardFromCollection(?string $code, $cards)
    {
        if (! $code) {
            return null;
        }
        $upper = mb_strtoupper(trim($code), 'UTF-8');
        $stripped = str_starts_with($upper, 'UID_') ? mb_substr($upper, 4, null, 'UTF-8') : $upper;

        $exactUid = $cards->first(fn ($c) => mb_strtoupper((string) $c->uid, 'UTF-8') === $upper);
        if ($exactUid) {
            return $exactUid;
        }

        if (ctype_digit($upper)) {
            $byId = $cards->first(fn ($c) => (string) $c->id === $upper);
            if ($byId) {
                return $byId;
            }
        }

        return $cards->first(function ($c) use ($upper, $stripped) {
            $cName = mb_strtoupper((string) $c->name, 'UTF-8');
            $cLatin = mb_strtoupper(trim((string) preg_replace('/\(.*?\)/', '', (string) $c->latin)), 'UTF-8');

            if ($stripped === 'E_TALING' || $stripped === 'ETALING') {
                return $cName === 'É' || $cLatin === 'É';
            }
            if ($stripped === 'E_PEPET' || $stripped === 'EPEPET') {
                return $cName === 'E' || $cLatin === 'E';
            }

            return $cName === $upper
                || $cName === $stripped
                || $cLatin === $stripped;
        });
    }

    public function formatSessionPayload(LearningSession $session): array
    {
        $student = $session->student ?? Student::with('classRoom')->find($session->student_id);
        $questionIds = $this->extractQuestionIds($session);
        $totalQuestions = max(1, count($questionIds));
        $currentIndex = min((int) ($session->current_question_index ?? 0), $totalQuestions - 1);

        $currentQuestionId = $questionIds[$currentIndex] ?? null;
        $currentQuestion = $currentQuestionId
            ? Question::with('category')->find($currentQuestionId)
            : Question::with('category')->first();

        $expectedSequence = [];
        if ($currentQuestion) {
            $rawSeq = is_array($currentQuestion->rfid_sequence)
                ? $currentQuestion->rfid_sequence
                : (json_decode($currentQuestion->rfid_sequence ?? '[]', true) ?: []);
            $expectedSequence = array_values(array_map(
                fn ($item) => is_array($item) ? (string) ($item['uid'] ?? $item['base'] ?? '') : (string) $item,
                $rawSeq
            ));
        }

        $state = $this->extractBoardState($session);
        $qKey = (string) $currentIndex;
        $rawPlaced = (array) ($state['answers_by_question'][$qKey] ?? $state['placed_cards'] ?? []);

        $placedSequence = [];
        foreach ($rawPlaced as $item) {
            if (is_array($item)) {
                foreach ($item as $sub) {
                    if ($sub !== null && $sub !== '') {
                        $placedSequence[] = (string) $sub;
                    }
                }
            } elseif ($item !== null && $item !== '') {
                $placedSequence[] = (string) $item;
            }
        }

        $instruction = $state['instruction'] ?? null;
        $levelLabel = $state['level_label'] ?? ucfirst((string) ($session->level ?? 'Ngalagena'));
        $isExamMode = ($session->mode === 'ujian');

        $allCards = RfidCard::all();
        $groups = $this->buildSyllableGroups($expectedSequence, $allCards);
        $slotCount = count($groups);

        $slotsStatus = [];
        $activeSlotIndex = $slotCount;
        $needsRarangkenActive = false;
        $isQuestionCompleted = false;

        if ($isExamMode) {
            $examPlacedGroups = $this->groupExamPlacedCards($placedSequence, $allCards);
            $combinedExamGlyph = implode('', array_column($examPlacedGroups, 'glyph'));
            $isFilled = ($combinedExamGlyph !== '');
            $activeSlotIndex = 0;

            $slotsStatus[] = [
                'slot_index'      => 0,
                'state'           => $isFilled ? 'filled' : 'empty',
                'is_active'       => true,
                'is_filled'       => $isFilled,
                'is_complete'     => false,
                'needs_rarangken' => false,
                'target'          => null,
                'placed'          => $isFilled ? [
                    'code'  => implode(' + ', $placedSequence),
                    'label' => $combinedExamGlyph,
                    'latin' => null,
                ] : null,
            ];

            $isQuestionCompleted = false;
        } else {
            $cursor = 0;
            $totalPlaced = count($placedSequence);

            foreach ($groups as $gIdx => $group) {
                $neededCount = count($group['codes']);
                $slice = array_slice($placedSequence, $cursor, $neededCount);
                $cursor += count($slice);

                $filledCount = count($slice);
                $isComplete = ($filledCount >= $neededCount);
                $isPartial = ($filledCount > 0 && $filledCount < $neededCount);

                if (! $isComplete && $activeSlotIndex === $slotCount) {
                    $activeSlotIndex = $gIdx;
                    if ($isPartial) {
                        $needsRarangkenActive = true;
                    }
                }

                $placedGlyph = '';
                $placedLatinParts = [];
                $placedCodes = [];

                foreach ($slice as $sIdx => $pCode) {
                    $pCard = $this->matchCardFromCollection($pCode, $allCards);
                    $pChar = $pCard?->char_sundanese ?: ($pCard?->name ?: $pCode);
                    if ($sIdx > 0) {
                        $pChar = $this->cleanRarangkenGlyph($pChar);
                    }
                    $placedGlyph .= $pChar;
                    $placedLatinParts[] = $pCard?->latin ?: ($pCard?->name ?: $pCode);
                    $placedCodes[] = $pCode;
                }

                $slotState = 'empty';
                if ($isComplete) {
                    $slotState = 'complete';
                } elseif ($isPartial) {
                    $slotState = 'needs_rarangken';
                }

                $slotsStatus[] = [
                    'slot_index'      => $gIdx,
                    'state'           => $slotState,
                    'is_active'       => ($gIdx === $activeSlotIndex),
                    'is_filled'       => ($filledCount > 0),
                    'is_complete'     => $isComplete,
                    'needs_rarangken' => $isPartial,
                    'expected_steps'  => $neededCount,
                    'completed_steps' => $filledCount,
                    'target'          => [
                        'code'           => $group['base_code'],
                        'label'          => $group['combined_glyph'],
                        'base_label'     => $group['base_char'],
                        'latin'          => $group['base_latin'],
                        'has_rarangken'  => count($group['rarangken']) > 0,
                        'rarangken_list' => array_column($group['rarangken'], 'latin'),
                    ],
                    'placed'          => ($filledCount > 0) ? [
                        'code'  => implode(' + ', $placedCodes),
                        'label' => $placedGlyph,
                        'latin' => implode(' + ', $placedLatinParts),
                    ] : null,
                ];
            }

            $isQuestionCompleted = ($slotCount > 0 && $totalPlaced >= count($expectedSequence));
        }

        $fullCombinedSundanese = implode('', array_column($groups, 'combined_glyph'));
        if ($fullCombinedSundanese === '' && ! empty($currentQuestion?->sundanese_text)) {
            $fullCombinedSundanese = $currentQuestion->sundanese_text;
        }

        // Ambil log cukup 1x dan hitung metriknya sekaligus
        $allLogs = CardActivityLog::where('learning_session_id', $session->id)
            ->orderByDesc('id')
            ->get();

        $jumlahBenar = $allLogs->where('is_correct', true)->count();
        $jumlahSalah = $allLogs->where('is_correct', false)->count();
        $totalPercobaan = $allLogs->count();
        $recentLogs = $allLogs->take(20);

        $wordTitle = $currentQuestion?->title ?? $currentQuestion?->word_target ?? 'Soal Aksara Sunda';

        return [
            'id'                     => $session->id,
            'session_code'           => $session->session_code,
            'mode'                   => $isExamMode ? 'ujian' : 'belajar',
            'level_label'            => $levelLabel,
            'class_name'             => $student?->classRoom?->name ?? 'Kelas Umum',
            'student_name'           => $student?->name ?? 'Siswa',
            'instruction'            => $instruction,
            'status'                 => $session->status,
            'started_at'             => $session->started_at?->toIso8601String(),
            'current_question_index' => $currentIndex,
            'current_slot_index'     => $activeSlotIndex,
            'needs_rarangken_active' => $isExamMode ? false : $needsRarangkenActive,
            'total_questions'        => $totalQuestions,
            'is_last_question'       => $currentIndex >= ($totalQuestions - 1),
            'is_question_completed'  => $isQuestionCompleted,
            'full_sundanese_word'    => $isExamMode ? null : $fullCombinedSundanese,
            'current_question'       => $currentQuestion ? [
                'id'             => $currentQuestion->id,
                'title'          => $wordTitle,
                'prompt_text'    => $currentQuestion->prompt_text ?? ('Susun aksara Sunda untuk kata: ' . $wordTitle),
                'latin_text'     => $currentQuestion->latin_text ?? $wordTitle,
                'sundanese_text' => $isExamMode ? null : $fullCombinedSundanese,
                'audio_path'     => $isExamMode ? null : ($currentQuestion->audio_path ?? null),
                'hint_text'      => $isExamMode ? null : ($currentQuestion->hint_text ?? null),
                'question_type'  => $isExamMode ? 'exam_single_canvas' : ($slotCount <= 1 ? 'single' : 'sequence'),
                'slot_count'     => $isExamMode ? 1 : $slotCount,
                'rfid_sequence'  => $isExamMode ? [] : $expectedSequence,
            ] : null,
            'slots_status'           => $slotsStatus,
            'metrics'                => [
                'jumlah_benar'    => $jumlahBenar,
                'jumlah_salah'    => $jumlahSalah,
                'total_percobaan' => $totalPercobaan,
            ],
            'logs'                   => $recentLogs->map(fn (CardActivityLog $log) => [
                'id'         => $log->id,
                'is_correct' => (bool) $log->is_correct,
                'notes'      => $log->notes ?: ("Slot {$log->slot_position}: {$log->card_uid}"),
                'time_label' => $log->created_at?->format('H:i:s') ?? '',
            ])->values(),
        ];
    }

    private function formatCompletedSummary(LearningSession $session): array
    {
        $student = $session->student ?? Student::with('classRoom')->find($session->student_id);
        $allLogs = CardActivityLog::where('learning_session_id', $session->id)->get();
        $benar = $allLogs->where('is_correct', true)->count();
        $salah = $allLogs->where('is_correct', false)->count();
        $percobaan = $allLogs->count();
        $accuracy = $percobaan > 0 ? (int) round(($benar / $percobaan) * 100) : 0;

        return [
            'id'               => $session->id,
            'mode'             => $session->mode === 'ujian' ? 'ujian' : 'belajar',
            'class_name'       => $student?->classRoom?->name ?? 'Kelas Umum',
            'student_name'     => $student?->name ?? 'Siswa',
            'total_questions'  => max(1, count($this->extractQuestionIds($session))),
            'jumlah_benar'     => $benar,
            'jumlah_salah'     => $salah,
            'total_percobaan'  => $percobaan,
            'accuracy_percent' => $accuracy,
            'ended_at'         => $session->ended_at ? date('H:i', strtotime((string) $session->ended_at)) : '-',
        ];
    }

    private function extractQuestionIds(LearningSession $session): array
    {
        $ids = is_array($session->question_ids)
            ? $session->question_ids
            : (json_decode($session->question_ids ?? '[]', true) ?: []);

        if (empty($ids)) {
            $firstId = Question::orderBy('id')->value('id');
            return $firstId ? [$firstId] : [];
        }

        return array_values($ids);
    }

    public function extractBoardState(LearningSession $session): array
    {
        $raw = is_array($session->board_slots_state)
            ? $session->board_slots_state
            : (json_decode($session->board_slots_state ?? '[]', true) ?: []);

        if (isset($raw[0])) {
            return [
                'current_slot_index'  => 0,
                'placed_cards'        => [],
                'answers_by_question' => [],
                'instruction'         => null,
                'level_label'         => null,
            ];
        }

        $answersMap = is_array($raw['answers_by_question'] ?? null)
            ? $raw['answers_by_question']
            : [];

        $currentKey = (string) ($session->current_question_index ?? 0);
        if (! isset($answersMap[$currentKey]) && ! empty($raw['placed_cards'])) {
            $answersMap[$currentKey] = array_values((array) $raw['placed_cards']);
        }

        return [
            'current_slot_index'  => (int) ($raw['current_slot_index'] ?? 0),
            'placed_cards'        => array_values((array) ($raw['placed_cards'] ?? [])),
            'answers_by_question' => $answersMap,
            'instruction'         => $raw['instruction'] ?? null,
            'level_label'         => $raw['level_label'] ?? null,
        ];
    }
}