<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class TranslationController extends Controller
{
    public function __construct(
        protected TranslationService $translationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['locale', 'key', 'content', 'tag']);
        $translations = $this->translationService->list($filters);

        return response()->json([
            'success' => true,
            'data' => $translations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'locale' => 'required|string|max:10',
            'key' => 'required|string|max:255',
            'content' => 'required|string',
            'tags' => 'sometimes|array',
            'tags.*' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $translation = $this->translationService->create($request->all());

        return response()->json([
            'success' => true,
            'data' => $translation,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $translation = $this->translationService->show($id);

        if (!$translation) {
            return response()->json([
                'success' => false,
                'message' => 'Translation not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $translation,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'locale' => 'sometimes|string|max:10',
            'key' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'tags' => 'sometimes|array',
            'tags.*' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $translation = $this->translationService->update($id, $request->all());

        if (!$translation) {
            return response()->json([
                'success' => false,
                'message' => 'Translation not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $translation,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->translationService->delete($id);

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Translation not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Translation deleted successfully',
        ]);
    }

    public function export(): JsonResponse
    {
        $startTime = microtime(true);
        $data = $this->translationService->exportJson();
        $endTime = microtime(true);

        return response()->json([
            'success' => true,
            'execution_time' => ($endTime - $startTime) * 1000 . 'ms',
            'data' => $data,
        ]);
    }
}
