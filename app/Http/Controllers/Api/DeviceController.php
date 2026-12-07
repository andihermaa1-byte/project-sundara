<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CardActivityLog;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(
        private readonly SessionController $sessionController
    ) {}

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid'       => ['nullable', 'string', 'max:100'],
            'card_code' => ['nullable', 'string', 'max:100'],
            'device_id' => ['nullable', 'string', 'max:100'],
        ]);

        $rawIdentifier = trim((string) ($validated['card_code'] ?? $validated['uid'] ?? ''));

        if ($rawIdentifier === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Parameter uid atau card_code wajib dikirim.',
            ], 422);
        }

        $allCards = RfidCard::all();
        $card = $this->sessionController->matchCardFromCollection($rawIdentifier, $allCards);

        if (! $card) {
            return response()->json([
                'status'  => 'unknown_card',
                'message' => 'Kartu RFID belum terdaftar di sistem: ' . $rawIdentifier,
            ], 404);
        }

        $session = LearningSession::with('student.classRoom')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return response()->json([
                'status'  => 'no_active_session',
                'message' => 'Kartu terbaca (' . ($card->char_sundanese ?: $card->name) . '), namun belum ada sesi aktif.',
                'card'    => [
                    'code'       => $card->uid,
                    'label'      => $card->char_sundanese ?: $card->name,
                    'latin'      => $card->latin ?: $card->name,
                    'audio_path' => $card->audio_path ?? null,
                ],
            ]);
        }

        $questionIds = is_array($session->question_ids)
            ? $session->question_ids
            : (json_decode($session->question_ids ?? '[]', true) ?: []);

        $currentIndex = (int) ($session->current_question_index ?? 0);
        $questionId = $questionIds[$currentIndex] ?? Question::orderBy('id')->value('id');
        $question = $questionId ? Question::find($questionId) : null;

        if (! $question) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Soal aktif tidak ditemukan.',
            ], 404);
        }

        $rawSeq = is_array($question->rfid_sequence)
            ? $question->rfid_sequence
            : (json_decode($question->rfid_sequence ?? '[]', true) ?: []);
        $expectedSequence = array_values(array_map(
            fn ($item) => is_array($item) ? (string) ($item['uid'] ?? $item['base'] ?? '') : (string) $item,
            $rawSeq
        ));

        $state = $this->sessionController->extractBoardState($session);
        $qKey = (string) $currentIndex;
        $placedCards = array_values((array) ($state['answers_by_question'][$qKey] ?? []));

        $isExamMode = ($session->mode === 'ujian');
        $groups = $this->sessionController->buildSyllableGroups($expectedSequence, $allCards);

        // ==================== MODE UJIAN: REKAM SUSUNAN KARTU TANPA MEMBOCORKAN BENAR/SALAH ====================
        // Evaluasi akhir dihitung 1x per soal saat ujian diselesaikan agar reset/tap bertahap tidak merusak skor
        if ($isExamMode) {
            $placedCards[] = $card->uid;
            $state['answers_by_question'][$qKey] = $placedCards;
            $state['placed_cards'] = $placedCards;
            $state['current_slot_index'] = count($placedCards);

            $session->update([
                'board_slots_state' => $state,
            ]);

            return response()->json([
                'status'             => 'recorded',
                'mode'               => 'ujian',
                'is_correct'         => null,
                'active_slot_index'  => 0,
                'question_completed' => false,
                'message'            => 'Kartu terpasang.',
                'card'               => [
                    'code'  => $card->uid,
                    'label' => $card->char_sundanese ?: $card->name,
                ],
                'session'            => $this->sessionController->formatSessionPayload($session->fresh('student.classRoom')),
            ]);
        }

        // ==================== MODE BELAJAR / LATIHAN ====================
        $stepIndex = count($placedCards);
        $totalSteps = count($expectedSequence);

        if ($stepIndex >= $totalSteps) {
            return response()->json([
                'status'  => 'already_completed',
                'message' => 'Semua huruf pada soal ini sudah lengkap!',
                'card'    => [
                    'code'       => $card->uid,
                    'label'      => $card->char_sundanese ?: $card->name,
                    'latin'      => $card->latin ?: $card->name,
                    'audio_path' => $card->audio_path ?? null,
                ],
                'session' => $this->sessionController->formatSessionPayload($session),
            ]);
        }

        $activeSlotNumber = 1;
        $stepCursor = 0;
        foreach ($groups as $gIdx => $g) {
            if ($stepIndex < $stepCursor + count($g['codes'])) {
                $activeSlotNumber = $gIdx + 1;
                break;
            }
            $stepCursor += count($g['codes']);
        }

        $expectedCode = trim((string) ($expectedSequence[$stepIndex] ?? ''));
        $expectedCardObj = $this->sessionController->matchCardFromCollection($expectedCode, $allCards);
        $isExpectedRarangken = strtolower((string) ($expectedCardObj?->type ?? '')) === 'rarangken';

        $isCorrect = $expectedCardObj
            ? ($expectedCardObj->id === $card->id)
            : (mb_strtoupper((string) $card->uid, 'UTF-8') === mb_strtoupper($expectedCode, 'UTF-8'));

        if ($isCorrect) {
            $placedCards[] = $card->uid;
            $nextStep = count($placedCards);
            $isAllCompleted = ($nextStep >= $totalSteps);

            $nextExpectedCode = $expectedSequence[$nextStep] ?? null;
            $nextExpectedCard = $nextExpectedCode
                ? $this->sessionController->matchCardFromCollection($nextExpectedCode, $allCards)
                : null;
            $stillNeedsRarangken = ! $isAllCompleted
                && strtolower((string) ($nextExpectedCard?->type ?? '')) === 'rarangken';

            $state['answers_by_question'][$qKey] = $placedCards;
            $state['placed_cards'] = $placedCards;
            $state['current_slot_index'] = $nextStep;

            $session->update([
                'board_slots_state' => $state,
            ]);

            CardActivityLog::create([
                'learning_session_id' => $session->id,
                'question_id'         => $question->id,
                'slot_position'       => $activeSlotNumber,
                'card_uid'            => $card->uid,
                'is_correct'          => true,
                'evaluation_status'   => 'correct',
                'notes'               => sprintf('[Belajar] Benar di slot %d: %s (%s).', $activeSlotNumber, $card->name, $card->uid),
            ]);

            if ($isAllCompleted) {
                $statusType = 'correct';
                $msg = 'Hebat! Susunan aksara Sunda sudah benar semua.';
            } elseif ($stillNeedsRarangken) {
                $statusType = 'needs_rarangken';
                $msg = sprintf(
                    'Huruf %s benar! Silakan masukkan rarangkén pada Slot %d.',
                    $card->name,
                    $activeSlotNumber
                );
            } else {
                $statusType = 'correct';
                $msg = sprintf('Slot %d lengkap & benar! Lanjut ke slot berikutnya.', $activeSlotNumber);
            }

            return response()->json([
                'status'             => $statusType,
                'mode'               => 'belajar',
                'is_correct'         => true,
                'needs_rarangken'    => $stillNeedsRarangken,
                'active_slot_index'  => $activeSlotNumber - 1,
                'question_completed' => $isAllCompleted,
                'message'            => $msg,
                'card'               => [
                    'code'       => $card->uid,
                    'label'      => $card->char_sundanese ?: $card->name,
                    'latin'      => $card->latin ?: $card->name,
                    'audio_path' => $card->audio_path ?? null,
                ],
                'session'            => $this->sessionController->formatSessionPayload($session->fresh('student.classRoom')),
            ]);
        }

        $targetLabel = $expectedCardObj?->name ?: $expectedCode;
        $errorMessage = $isExpectedRarangken
            ? sprintf(
                'Rarangkén belum tepat (terbaca %s). Silakan masukkan rarangkén yang sesuai pada Slot %d.',
                $card->name,
                $activeSlotNumber
            )
            : sprintf(
                'Kartu belum tepat (terbaca %s, target Slot %d: %s). Coba periksa kembali.',
                $card->name,
                $activeSlotNumber,
                $targetLabel
            );

        CardActivityLog::create([
            'learning_session_id' => $session->id,
            'question_id'         => $question->id,
            'slot_position'       => $activeSlotNumber,
            'card_uid'            => $card->uid,
            'is_correct'          => false,
            'evaluation_status'   => 'wrong',
            'notes'               => sprintf('[Belajar] Salah di slot %d: menempelkan %s (%s), target %s.', $activeSlotNumber, $card->name, $card->uid, $expectedCode),
        ]);

        return response()->json([
            'status'             => 'wrong',
            'mode'               => 'belajar',
            'is_correct'         => false,
            'needs_rarangken'    => $isExpectedRarangken,
            'active_slot_index'  => $activeSlotNumber - 1,
            'question_completed' => false,
            'expected_debug'     => $expectedCode,
            'message'            => $errorMessage,
            'card'               => [
                'code'       => $card->uid,
                'label'      => $card->char_sundanese ?: $card->name,
                'latin'      => $card->latin ?: $card->name,
                'audio_path' => $card->audio_path ?? null,
            ],
            'session'            => $this->sessionController->formatSessionPayload($session->fresh('student.classRoom')),
        ]);
    }
}