<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RfidCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class RfidCardController extends Controller
{
    public function index(): JsonResponse
    {
        $cards = RfidCard::orderBy('id')->get()->map(function (RfidCard $card) {
            $syllables = $this->buildSyllableItemsForCard($card);

            return [
                'id'             => $card->id,
                'uid'            => $card->uid,
                'name'           => $card->name,
                'char_sundanese' => $card->char_sundanese,
                'type'           => $card->type,
                'latin'          => $card->latin,
                'syllables'      => $syllables,
                'recorded_count' => collect($syllables)->where('has_audio', true)->count(),
                'total_count'    => count($syllables),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $cards,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid'            => 'required|string|unique:rfid_cards,uid',
            'name'           => 'required|string',
            'char_sundanese' => 'required|string',
            'type'           => 'required|in:ngalagena,swara,rarangken',
            'latin'          => 'required|string',
        ]);

        $validated['uid'] = mb_strtoupper(trim($validated['uid']), 'UTF-8');
        $card = RfidCard::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kartu RFID berhasil didaftarkan.',
            'data'    => $card,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $card = RfidCard::findOrFail($id);

        $validated = $request->validate([
            'uid'            => ['required', 'string', Rule::unique('rfid_cards', 'uid')->ignore($card->id)],
            'name'           => 'required|string',
            'char_sundanese' => 'required|string',
            'type'           => 'required|in:ngalagena,swara,rarangken',
            'latin'          => 'required|string',
        ]);

        $validated['uid'] = mb_strtoupper(trim($validated['uid']), 'UTF-8');
        $card->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data kartu RFID berhasil diperbarui.',
            'data'    => $card,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        RfidCard::findOrFail($id)->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kartu RFID berhasil dihapus.',
        ]);
    }

    /**
     * Menyimpan file audio rekaman suara suku kata ke public/audio/syllables/{key}.{ext}
     */
    public function storeAudio(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'syllable_key' => ['required', 'string', 'regex:/^[a-z0-9_]+$/'],
            'audio'        => ['required', 'file', 'max:5120'],
        ]);

        $key = $validated['syllable_key'];
        $dir = public_path('audio/syllables');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        foreach (['webm', 'mp3', 'wav', 'ogg', 'm4a'] as $oldExt) {
            $oldFile = $dir . DIRECTORY_SEPARATOR . $key . '.' . $oldExt;
            if (File::exists($oldFile)) {
                File::delete($oldFile);
            }
        }

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
        if (! in_array($ext, ['webm', 'mp3', 'wav', 'ogg', 'm4a'], true)) {
            $ext = 'webm';
        }

        $filename = $key . '.' . $ext;
        $file->move($dir, $filename);

        return response()->json([
            'status'    => 'success',
            'message'   => "Rekaman suara '{$key}' berhasil disimpan.",
            'audio_url' => asset('audio/syllables/' . $filename) . '?v=' . time(),
        ]);
    }

    public function deleteAudio(string $key): JsonResponse
    {
        if (! preg_match('/^[a-z0-9_]+$/', $key)) {
            return response()->json(['status' => 'error', 'message' => 'Kunci audio tidak valid.'], 422);
        }

        $dir = public_path('audio/syllables');
        foreach (['webm', 'mp3', 'wav', 'ogg', 'm4a'] as $ext) {
            $path = $dir . DIRECTORY_SEPARATOR . $key . '.' . $ext;
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Rekaman suara '{$key}' dihapus.",
        ]);
    }

    /**
     * Menghasilkan daftar kunci suku kata & variasi rarangkén vokal untuk sebuah kartu.
     * Mendukung karakter UTF-8 seperti 'é' (Swara É).
     */
    private function buildSyllableItemsForCard(RfidCard $card): array
    {
        $type = strtolower((string) $card->type);
        $rawSource = mb_strtolower(trim((string) preg_replace('/\(.*?\)/', '', $card->latin ?: $card->name)), 'UTF-8');
        $cleanBase = preg_replace('/[^a-zé]/u', '', $rawSource);

        if ($type === 'rarangken' || $cleanBase === '') {
            return [];
        }

        if ($type === 'swara') {
            $uidUpper = mb_strtoupper((string) $card->uid, 'UTF-8');
            $isTaling = ($cleanBase === 'é')
                || str_contains($rawSource, 'taling')
                || str_contains($uidUpper, 'TALING')
                || str_contains($uidUpper, 'É');

            if ($isTaling) {
                return [
                    $this->makeAudioMeta('e_taling', 'É (taling)', 'Vokal Swara É (seperti pada "énak" / "émbér")', $card->char_sundanese),
                ];
            }

            if ($cleanBase === 'e' || str_contains($rawSource, 'pepet') || str_contains($uidUpper, 'PEPET')) {
                return [
                    $this->makeAudioMeta('e_pepet', 'E (pepet)', 'Vokal Swara E (seperti pada "empat")', $card->char_sundanese),
                ];
            }

            return [
                $this->makeAudioMeta($cleanBase, mb_strtoupper($card->name, 'UTF-8'), 'Vokal Swara Mandiri', $card->char_sundanese),
            ];
        }

        $stem = preg_replace('/a$/', '', $cleanBase);
        $baseChar = $card->char_sundanese;

        return [
            $this->makeAudioMeta($stem . 'a', strtoupper($stem . 'a'), 'Dasar (tanpa rarangkén)', $baseChar),
            $this->makeAudioMeta($stem . 'i', strtoupper($stem . 'i'), '+ Panghulu (i)', $baseChar . 'ᮤ'),
            $this->makeAudioMeta($stem . 'u', strtoupper($stem . 'u'), '+ Panyuku (u)', $baseChar . 'ᮥ'),
            $this->makeAudioMeta($stem . 'e_pepet', strtoupper($stem . 'e') . ' (pepet)', '+ Pamepet (e seperti "empat")', $baseChar . 'ᮨ'),
            $this->makeAudioMeta($stem . 'e_taling', strtoupper($stem . 'é') . ' (taling)', '+ Panéléng (é seperti "lélé")', $baseChar . 'ᮦ'),
            $this->makeAudioMeta($stem . 'o', strtoupper($stem . 'o'), '+ Panolong (o)', $baseChar . 'ᮧ'),
            $this->makeAudioMeta($stem . 'eu', strtoupper($stem . 'eu'), '+ Paneuleung (eu Sunda)', $baseChar . 'ᮩ'),
            $this->makeAudioMeta($stem . '_mati', strtoupper($stem) . ' (mati)', '+ Pamaéh (konsonan mati)', $baseChar . '᮪'),
        ];
    }

    private function makeAudioMeta(string $key, string $label, string $desc, string $glyph): array
    {
        $url = $this->findExistingAudioUrl($key);

        return [
            'key'         => $key,
            'label'       => $label,
            'description' => $desc,
            'glyph'       => $glyph,
            'has_audio'   => $url !== null,
            'audio_url'   => $url,
        ];
    }

    private function findExistingAudioUrl(string $key): ?string
    {
        $dir = public_path('audio/syllables');
        foreach (['webm', 'mp3', 'wav', 'ogg', 'm4a'] as $ext) {
            $path = $dir . DIRECTORY_SEPARATOR . $key . '.' . $ext;
            if (File::exists($path)) {
                return asset('audio/syllables/' . $key . '.' . $ext) . '?v=' . File::lastModified($path);
            }
        }

        return null;
    }
}