<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\RfidCard;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class LearningSessionPageController extends Controller
{
    private function resolveUserId(Request $request): ?int
    {
        if (auth()->check()) {
            return (int) auth()->id();
        }

        $bearer = $request->bearerToken();
        if (! $bearer && $request->hasHeader('Authorization')) {
            $header = (string) $request->header('Authorization');
            if (preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
                $bearer = trim($matches[1]);
            }
        }

        if ($bearer) {
            $tokenModel = PersonalAccessToken::findToken($bearer);
            if ($tokenModel && $tokenModel->tokenable) {
                return (int) $tokenModel->tokenable->id;
            }
        }

        return null;
    }

    public function index(Request $request): View
    {
        $userId = $this->resolveUserId($request);

        if ($userId !== null) {
            $classes = ClassRoom::where('user_id', $userId)
                ->withCount('students')
                ->orderBy('name')
                ->get();

            $ownedClassIds = $classes->pluck('id');

            $students = Student::with('classRoom')
                ->whereIn('class_room_id', $ownedClassIds)
                ->orderBy('name')
                ->get();

            $ownedStudentIds = $students->pluck('id');

            $questionsQuery = Question::with('category')->orderBy('id');
            if (Schema::hasColumn('questions', 'user_id')) {
                $questionsQuery->where('user_id', $userId);
            }
            $questions = $questionsQuery->get();

            $activeSession = LearningSession::with(['student.classRoom'])
                ->whereIn('student_id', $ownedStudentIds)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();
        } else {
            $classes = collect();
            $students = collect();
            $questions = collect();
            $activeSession = null;
        }

        return view('sesi-pembelajaran.index', [
            'classes'       => $classes,
            'students'      => $students,
            'questions'     => $questions,
            'activeSession' => $activeSession,
        ]);
    }

    public function kiosk(Request $request): View
    {
        $userId = $this->resolveUserId($request);

        if ($userId !== null) {
            $ownedStudentIds = Student::whereIn(
                'class_room_id',
                ClassRoom::where('user_id', $userId)->pluck('id')
            )->pluck('id');

            $activeSession = LearningSession::with(['student.classRoom'])
                ->whereIn('student_id', $ownedStudentIds)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();
        } else {
            $activeSession = LearningSession::with(['student.classRoom'])
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();
        }

        $cards = RfidCard::orderBy('type')
            ->orderBy('name')
            ->get();

        return view('smart-board.index', [
            'activeSession' => $activeSession,
            'cards'         => $cards,
        ]);
    }
}