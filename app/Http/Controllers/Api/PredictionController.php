<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Student;
use App\Services\RandomForestKnowledgeTracingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PredictionController extends Controller
{
    public function __construct(
        private readonly RandomForestKnowledgeTracingService $rfService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $result = $this->rfService->runKnowledgeTracing('predict_all');

        if (($result['status'] ?? '') !== 'success') {
            return response()->json($result, 500);
        }

        $userId = (int) $request->user()->id;
        $ownedStudentIds = Student::whereIn(
            'class_room_id',
            ClassRoom::where('user_id', $userId)->pluck('id')
        )->pluck('id')->map(fn ($id) => (int) $id)->all();

        $allowedSet = array_flip($ownedStudentIds);

        if (isset($result['data']) && is_array($result['data'])) {
            $result['data'] = array_values(array_filter(
                $result['data'],
                fn ($row) => isset($allowedSet[(int) ($row['student_id'] ?? $row['id'] ?? 0)])
            ));
        }

        if (isset($result['predictions']) && is_array($result['predictions'])) {
            $result['predictions'] = array_values(array_filter(
                $result['predictions'],
                fn ($row) => isset($allowedSet[(int) ($row['student_id'] ?? $row['id'] ?? 0)])
            ));
        }

        return response()->json($result);
    }

    public function retrain(Request $request): JsonResponse
    {
        $result = $this->rfService->runKnowledgeTracing('retrain');

        if (($result['status'] ?? '') !== 'success') {
            return response()->json($result, 500);
        }

        return response()->json($result);
    }
}