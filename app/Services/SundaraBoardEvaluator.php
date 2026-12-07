<?php

namespace App\Services;

use App\Models\Question;
use App\Models\RfidCard;

class SundaraBoardEvaluator
{
    /**
     * Normalisasi elemen target slot dari `questions.rfid_sequence`.
     * Mendukung:
     * - String tunggal: "KA" atau "SI" atau "PANGHULU"
     * - Array/object per slot: ["base" => "SA", "rarangken" => "PANGHULU"] atau ["cards" => ["SA", "PANGHULU"]]
     */
    public function buildInitialSlots(Question $question, string $mode = 'latihan', int $slotCount = 4): array
    {
        $rawSeq = is_array($question->rfid_sequence)
            ? $question->rfid_sequence
            : (json_decode($question->rfid_sequence ?? '[]', true) ?: []);

        $targets = $this->normalizeSequenceToTargets($rawSeq);
        $activeTargetsCount = max(1, count($targets));

        $slots = [];
        for ($i = 1; $i <= $slotCount; $i++) {
            $target = $targets[$i - 1] ?? null;
            $isWithinTarget = $i <= $activeTargetsCount;

            if ($mode === 'latihan') {
                $status = ($i === 1) ? 'active' : ($isWithinTarget ? 'locked' : 'locked');
            } else {
                // Mode ujian: slot target terbuka agar bisa diisi bebas/berurutan
                $status = $isWithinTarget ? ($i === 1 ? 'active' : 'empty') : 'locked';
            }

            $slots[] = [
                'slot_number'     => $i,
                'target'          => $target,
                'base_card'       => null,
                'rarangken_cards' => [],
                'status'          => $status, // active | locked | empty | correct | needs_rarangken | wrong | filled
                'feedback'        => null,
                'instruction'     => null,
            ];
        }

        return $slots;
    }

    /**
     * Evaluasi satu kartu RFID yang di-tap ke `slotNumber` pada mode tertentu.
     */
    public function evaluateScan(array $slots, int $slotNumber, RfidCard $card, string $mode = 'latihan'): array
    {
        $slots = array_values($slots);
        if (empty($slots)) {
            $slots = $this->fallbackEmptySlots(max(4, $slotNumber));
        }

        $index = max(0, min(count($slots) - 1, $slotNumber - 1));
        $slot = $slots[$index];
        $target = $slot['target'] ?? null;

        // Jika slot tidak punya target (slot ekstra / terkunci)
        if (!$target) {
            if ($mode === 'ujian') {
                $slot['base_card'] = $this->cardPayload($card);
                $slot['status'] = 'filled';
                $slot['feedback'] = 'Kartu terpasang';
                $slots[$index] = $slot;
                return [
                    'slots'             => $slots,
                    'evaluation_status' => 'filled',
                    'is_correct'        => false,
                    'message'           => "Kartu {$card->name} terpasang pada Slot {$slotNumber}.",
                ];
            }

            return [
                'slots'             => $slots,
                'evaluation_status' => 'wrong',
                'is_correct'        => false,
                'message'           => "Slot {$slotNumber} belum aktif atau tidak digunakan untuk soal ini.",
            ];
        }

        $expectedBase = $target['base'] ?? null;
        $expectedRarangken = $target['rarangken'] ?? []; // array of normalized tokens
        $slot['rarangken_cards'] = is_array($slot['rarangken_cards'] ?? null)
            ? array_values($slot['rarangken_cards'])
            : [];

        // Pasang kartu ke slot
        if ($card->type === 'rarangken') {
            $alreadyExists = collect($slot['rarangken_cards'])->contains('uid', $card->uid);
            if (!$alreadyExists) {
                $slot['rarangken_cards'][] = $this->cardPayload($card);
            }
        } else {
            $slot['base_card'] = $this->cardPayload($card);
        }

        // Mode Ujian: catat pemasangan tanpa memberi bocoran benar/salah instan
        if ($mode === 'ujian') {
            $slot['status'] = 'filled';
            $slot['feedback'] = 'Terpasang';
            $slot['instruction'] = null;
            $slots = $this->advanceUjianActiveSlot($slots, $index);
            $slots[$index] = $slot;

            return [
                'slots'             => $slots,
                'evaluation_status' => 'filled',
                'is_correct'        => true,
                'message'           => "Kartu {$card->name} terpasang pada Slot {$slotNumber}.",
            ];
        }

        // Mode Latihan: evaluasi ortografi & rarangkén per slot
        $baseMatches = $expectedBase
            ? $this->matchesToken($card, (string) $expectedBase) || (!empty($slot['base_card']) && $this->matchesPayloadToken($slot['base_card'], (string) $expectedBase))
            : true;

        // Jika target hanya rarangkén (misal soal pengenalan Panghulu)
        if (!$expectedBase && !empty($expectedRarangken)) {
            $matchedRarangken = $this->hasMatchingRarangken($slot['rarangken_cards'], $expectedRarangken);
            if ($matchedRarangken) {
                $slot['status'] = 'correct';
                $slot['feedback'] = 'Benar';
                $slot['instruction'] = null;
                $slots = $this->unlockNextLatihanSlot($slots, $index);
                $slots[$index] = $slot;

                return [
                    'slots'             => $slots,
                    'evaluation_status' => 'correct',
                    'is_correct'        => true,
                    'message'           => "Tepat! Kartu {$card->name} sesuai target.",
                ];
            }

            $slot['status'] = 'wrong';
            $slot['feedback'] = 'Salah';
            $slot['instruction'] = "Tap kartu rarangkén yang sesuai dengan target {$target['label']}.";
            $slots[$index] = $slot;

            return [
                'slots'             => $slots,
                'evaluation_status' => 'wrong',
                'is_correct'        => false,
                'message'           => "Kartu {$card->name} belum sesuai target {$target['label']}.",
            ];
        }

        // Jika aksara dasar salah
        if ($expectedBase && $card->type !== 'rarangken' && !$this->matchesToken($card, (string) $expectedBase)) {
            $slot['status'] = 'wrong';
            $slot['feedback'] = 'Salah';
            $slot['instruction'] = "Ganti kartu pada Slot " . str_pad((string) $slotNumber, 2, '0', STR_PAD_LEFT) . " dengan aksara {$target['base_label']} yang sesuai.";
            $slots[$index] = $slot;

            return [
                'slots'             => $slots,
                'evaluation_status' => 'wrong',
                'is_correct'        => false,
                'message'           => "Huruf {$card->name} kurang tepat pada Slot {$slotNumber}.",
            ];
        }

        // Aksara dasar sudah benar (atau sudah terpasang sebelumnya)
        $hasBaseInstalled = !empty($slot['base_card']) && $this->matchesPayloadToken($slot['base_card'], (string) $expectedBase);
        if (!$baseMatches || !$hasBaseInstalled) {
            $slot['status'] = 'wrong';
            $slot['feedback'] = 'Salah';
            $slot['instruction'] = "Tap dulu aksara dasar {$target['base_label']} pada Slot " . str_pad((string) $slotNumber, 2, '0', STR_PAD_LEFT) . ".";
            $slots[$index] = $slot;

            return [
                'slots'             => $slots,
                'evaluation_status' => 'wrong',
                'is_correct'        => false,
                'message'           => "Aksara dasar belum terpasang di Slot {$slotNumber}.",
            ];
        }

        // Cek apakah target membutuhkan rarangkén
        if (!empty($expectedRarangken)) {
            $rarangkenComplete = $this->hasMatchingRarangken($slot['rarangken_cards'], $expectedRarangken);
            if (!$rarangkenComplete) {
                $missingLabel = $target['rarangken_label'] ?? strtoupper(implode(', ', $expectedRarangken));
                $slot['status'] = 'needs_rarangken';
                $slot['feedback'] = 'Perlu Rarangkén';
                $slot['instruction'] = "Huruf dasar {$target['base_label']} sudah benar! Sekarang tap kartu rarangkén ({$missingLabel}) yang sesuai.";
                $slots[$index] = $slot;

                return [
                    'slots'             => $slots,
                    'evaluation_status' => 'needs_rarangken',
                    'is_correct'        => false,
                    'message'           => "Huruf dasar {$target['base_label']} benar, perlu rarangkén {$missingLabel}.",
                ];
            }
        }

        // Seluruh komponen slot ini sudah benar
        $slot['status'] = 'correct';
        $slot['feedback'] = 'Benar';
        $slot['instruction'] = null;
        $slots = $this->unlockNextLatihanSlot($slots, $index);
        $slots[$index] = $slot;

        return [
            'slots'             => $slots,
            'evaluation_status' => 'correct',
            'is_correct'        => true,
            'message'           => "Slot {$slotNumber} benar ({$target['label']}).",
        ];
    }

    public function isQuestionSolved(array $slots): bool
    {
        if (empty($slots)) {
            return false;
        }

        $hasTarget = false;
        foreach ($slots as $slot) {
            if (!empty($slot['target'])) {
                $hasTarget = true;
                if (($slot['status'] ?? null) !== 'correct') {
                    return false;
                }
            }
        }

        return $hasTarget;
    }

    public function buildTeacherInstruction(array $slots): ?string
    {
        foreach ($slots as $slot) {
            if (!empty($slot['instruction'])) {
                return $slot['instruction'];
            }
        }

        foreach ($slots as $slot) {
            if (!empty($slot['target']) && ($slot['status'] ?? null) === 'wrong') {
                $num = str_pad((string) ($slot['slot_number'] ?? 1), 2, '0', STR_PAD_LEFT);
                return "Periksa kembali kartu pada Slot {$num} dan sesuaikan dengan target ortografi.";
            }
            if (!empty($slot['target']) && ($slot['status'] ?? null) === 'needs_rarangken') {
                $num = str_pad((string) ($slot['slot_number'] ?? 1), 2, '0', STR_PAD_LEFT);
                return "Lengkapi rarangkén pada Slot {$num} sebelum melanjutkan.";
            }
        }

        return null;
    }

    private function fallbackEmptySlots(int $slotCount): array
    {
        $slots = [];
        for ($i = 1; $i <= $slotCount; $i++) {
            $slots[] = [
                'slot_number'     => $i,
                'target'          => null,
                'base_card'       => null,
                'rarangken_cards' => [],
                'status'          => 'empty',
                'feedback'        => null,
                'instruction'     => null,
            ];
        }
        return $slots;
    }

    private function normalizeSequenceToTargets(array $rawSeq): array
    {
        $targets = [];

        foreach ($rawSeq as $item) {
            if (is_array($item)) {
                $base = isset($item['base']) ? strtoupper(trim((string) $item['base'])) : null;
                $rar = $item['rarangken'] ?? [];
                $rarList = is_array($rar)
                    ? array_values(array_filter(array_map(fn($r) => strtoupper(trim((string) $r)), $rar)))
                    : (filled($rar) ? [strtoupper(trim((string) $rar))] : []);

                $targets[] = [
                    'label'           => strtoupper(trim((string) ($item['label'] ?? (($base ?? '') . (!empty($rarList) ? '+' . implode('+', $rarList) : ''))))),
                    'base'            => $base,
                    'base_label'      => $base,
                    'rarangken'       => $rarList,
                    'rarangken_label' => $item['rarangken_label'] ?? (!empty($rarList) ? implode(', ', $rarList) : null),
                ];
                continue;
            }

            $token = strtoupper(trim((string) $item));
            if ($token === '') {
                continue;
            }

            // Pemetaan suku kata umum / rarangkén agar fleksibel dengan seed data `["KA", "MA", "NA"]` atau `["SA+PANGHULU", "MA"]`
            if (str_contains($token, '+')) {
                $parts = array_values(array_filter(array_map('trim', explode('+', $token))));
                $base = $parts[0] ?? null;
                $rar = array_slice($parts, 1);
                $targets[] = [
                    'label'           => $token,
                    'base'            => $base,
                    'base_label'      => $base,
                    'rarangken'       => $rar,
                    'rarangken_label' => implode(', ', $rar),
                ];
                continue;
            }

            // Jika token adalah suku kata bervokal (misal KI, KU, KE, KO, SI)
            $syllableMap = [
                'KI' => ['KA', ['PANGHULU'], 'Panghulu (-i)'],
                'KU' => ['KA', ['PANYUKU'], 'Panyuku (-u)'],
                'KE' => ['KA', ['PAMEPET'], 'Pamepet (-e)'],
                'KO' => ['KA', ['PANOLONG'], 'Panolong (-o)'],
                'SI' => ['SA', ['PANGHULU'], 'Panghulu (-i)'],
                'SU' => ['SA', ['PANYUKU'], 'Panyuku (-u)'],
                'SE' => ['SA', ['PAMEPET'], 'Pamepet (-e)'],
                'SO' => ['SA', ['PANOLONG'], 'Panolong (-o)'],
            ];

            if (isset($syllableMap[$token])) {
                [$base, $rar, $rarLabel] = $syllableMap[$token];
                $targets[] = [
                    'label'           => $token,
                    'base'            => $base,
                    'base_label'      => $base,
                    'rarangken'       => $rar,
                    'rarangken_label' => $rarLabel,
                ];
                continue;
            }

            $targets[] = [
                'label'           => $token,
                'base'            => $token,
                'base_label'      => $token,
                'rarangken'       => [],
                'rarangken_label' => null,
            ];
        }

        return $targets;
    }

    private function matchesToken(RfidCard $card, string $expected): bool
    {
        $exp = strtoupper(trim($expected));
        $candidates = [
            strtoupper(trim((string) $card->uid)),
            strtoupper(trim((string) $card->name)),
            strtoupper(trim((string) $card->latin)),
            strtoupper(trim((string) $card->char_sundanese)),
        ];

        // Juga cocokkan awalan kode seperti UID_KA -> KA
        if (str_starts_with($candidates[0], 'UID_')) {
            $candidates[] = substr($candidates[0], 4);
        }

        return in_array($exp, $candidates, true);
    }

    private function matchesPayloadToken(array $cardPayload, string $expected): bool
    {
        $exp = strtoupper(trim($expected));
        $uid = strtoupper(trim((string) ($cardPayload['uid'] ?? '')));
        $name = strtoupper(trim((string) ($cardPayload['name'] ?? '')));
        $latin = strtoupper(trim((string) ($cardPayload['latin'] ?? '')));

        $candidates = [$uid, $name, $latin];
        if (str_starts_with($uid, 'UID_')) {
            $candidates[] = substr($uid, 4);
        }

        return in_array($exp, $candidates, true);
    }

    private function hasMatchingRarangken(array $installedRarangken, array $expectedRarangken): bool
    {
        foreach ($expectedRarangken as $req) {
            $found = false;
            foreach ($installedRarangken as $item) {
                if (is_array($item) && $this->matchesPayloadToken($item, $req)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }
        return true;
    }

    private function unlockNextLatihanSlot(array $slots, int $currentIndex): array
    {
        $nextIndex = $currentIndex + 1;
        if (isset($slots[$nextIndex]) && !empty($slots[$nextIndex]['target']) && ($slots[$nextIndex]['status'] ?? null) === 'locked') {
            $slots[$nextIndex]['status'] = 'active';
        }
        return $slots;
    }

    private function advanceUjianActiveSlot(array $slots, int $currentIndex): array
    {
        for ($i = $currentIndex + 1; $i < count($slots); $i++) {
            if (!empty($slots[$i]['target']) && ($slots[$i]['status'] ?? null) === 'empty') {
                $slots[$i]['status'] = 'active';
                break;
            }
        }
        return $slots;
    }

    private function cardPayload(RfidCard $card): array
    {
        return [
            'id'             => $card->id,
            'uid'            => $card->uid,
            'name'           => $card->name,
            'char_sundanese' => $card->char_sundanese,
            'type'           => $card->type,
            'latin'          => $card->latin,
        ];
    }
}