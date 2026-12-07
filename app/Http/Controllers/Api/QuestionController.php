<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    private function currentUserId(Request $request): int
    {
        return (int) $request->user()->id;
    }

    private function hasUserIdColumn(): bool
    {
        return Schema::hasColumn('questions', 'user_id');
    }

    private function ownedQuestionsQuery(Request $request)
    {
        $query = Question::query();
        if ($this->hasUserIdColumn()) {
            $query->where('user_id', $this->currentUserId($request));
        }
        return $query;
    }

    private function findOwnedQuestionOrFail(Request $request, $id): Question
    {
        return $this->ownedQuestionsQuery($request)->findOrFail($id);
    }

    public function indexCategories(Request $request): JsonResponse
    {
        if ($this->hasUserIdColumn()) {
            $userId = $this->currentUserId($request);
            $categories = Category::withCount([
                'questions' => fn ($q) => $q->where('user_id', $userId),
            ])->get();
            $totalQuestions = Question::where('user_id', $userId)->count();
        } else {
            $categories = Category::withCount('questions')->get();
            $totalQuestions = Question::count();
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'categories'      => $categories,
                'total_questions' => $totalQuestions,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->ownedQuestionsQuery($request)->with('category');

        if ($request->filled('category_id') && $request->category_id !== '') {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('word_target', 'like', "%{$search}%")
                  ->orWhere('sundanese_text', 'like', "%{$search}%");
            });
        }

        $questions = $query->orderBy('id', 'desc')->get()->map(function (Question $q) {
            return $this->appendAudioMeta($q);
        });

        return response()->json([
            'status' => 'success',
            'data'   => $questions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id'    => 'required|exists:categories,id',
            'word_target'    => 'required|string|max:100',
            'sundanese_text' => 'nullable|string|max:100',
            'rfid_sequence'  => 'required|array|min:1',
            'difficulty'     => 'nullable|integer|min:1|max:3',
        ]);

        if ($this->hasUserIdColumn()) {
            $validated['user_id'] = $this->currentUserId($request);
        }

        $question = Question::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Soal berhasil ditambahkan.',
            'data'    => $this->appendAudioMeta($question->load('category')),
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $question = $this->findOwnedQuestionOrFail($request, $id);

        $validated = $request->validate([
            'category_id'    => 'required|exists:categories,id',
            'word_target'    => 'required|string|max:100',
            'sundanese_text' => 'nullable|string|max:100',
            'rfid_sequence'  => 'required|array|min:1',
            'difficulty'     => 'nullable|integer|min:1|max:3',
        ]);

        $question->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Soal berhasil diperbarui.',
            'data'    => $this->appendAudioMeta($question->load('category')),
        ]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $question = $this->findOwnedQuestionOrFail($request, $id);
        $this->removeQuestionAudioFiles((int) $question->id);
        $question->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Soal berhasil dihapus.',
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $ownedRule = ['required', 'array', 'min:1'];
        $idRule = ['integer'];

        if ($this->hasUserIdColumn()) {
            $idRule[] = Rule::exists('questions', 'id')->where(fn ($q) => $q->where('user_id', $this->currentUserId($request)));
        } else {
            $idRule[] = 'exists:questions,id';
        }

        $validated = $request->validate([
            'ids'   => $ownedRule,
            'ids.*' => $idRule,
        ]);

        foreach ($validated['ids'] as $qId) {
            $this->removeQuestionAudioFiles((int) $qId);
        }

        $deletedCount = $this->ownedQuestionsQuery($request)->whereIn('id', $validated['ids'])->delete();

        return response()->json([
            'status'        => 'success',
            'message'       => "{$deletedCount} soal berhasil dihapus.",
            'deleted_count' => $deletedCount,
        ]);
    }

    /**
     * Menyimpan rekaman suara pelafalan kata utuh untuk soal ke public/audio/questions/question_{id}.{ext}
     */
    public function storeAudio(Request $request, int $id): JsonResponse
    {
        $question = $this->findOwnedQuestionOrFail($request, $id);

        $request->validate([
            'audio' => ['required', 'file', 'max:8192'],
        ]);

        $dir = public_path('audio/questions');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $this->removeQuestionAudioFiles($question->id);

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
        if (! in_array($ext, ['webm', 'mp3', 'wav', 'ogg', 'm4a'], true)) {
            $ext = 'webm';
        }

        $filename = 'question_' . $question->id . '.' . $ext;
        $file->move($dir, $filename);

        $relativeUrl = '/audio/questions/' . $filename;

        if (Schema::hasColumn('questions', 'audio_path')) {
            $question->update(['audio_path' => $relativeUrl]);
        }

        return response()->json([
            'status'    => 'success',
            'message'   => "Rekaman pelafalan kata \"{$question->word_target}\" berhasil disimpan.",
            'audio_url' => asset('audio/questions/' . $filename) . '?v=' . time(),
        ]);
    }

    public function deleteAudio(Request $request, int $id): JsonResponse
    {
        $question = $this->findOwnedQuestionOrFail($request, $id);
        $this->removeQuestionAudioFiles($question->id);

        if (Schema::hasColumn('questions', 'audio_path')) {
            $question->update(['audio_path' => null]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Rekaman pelafalan kata \"{$question->word_target}\" dihapus.",
        ]);
    }

    private function appendAudioMeta(Question $question): array
    {
        $arr = $question->toArray();
        $url = $this->findExistingQuestionAudioUrl((int) $question->id);
        $arr['has_audio'] = $url !== null;
        $arr['audio_url'] = $url;

        return $arr;
    }

    private function findExistingQuestionAudioUrl(int $questionId): ?string
    {
        $dir = public_path('audio/questions');
        foreach (['webm', 'mp3', 'wav', 'ogg', 'm4a'] as $ext) {
            $path = $dir . DIRECTORY_SEPARATOR . 'question_' . $questionId . '.' . $ext;
            if (File::exists($path)) {
                return asset('audio/questions/question_' . $questionId . '.' . $ext) . '?v=' . File::lastModified($path);
            }
        }

        return null;
    }

    private function removeQuestionAudioFiles(int $questionId): void
    {
        $dir = public_path('audio/questions');
        foreach (['webm', 'mp3', 'wav', 'ogg', 'm4a'] as $ext) {
            $path = $dir . DIRECTORY_SEPARATOR . 'question_' . $questionId . '.' . $ext;
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }
}