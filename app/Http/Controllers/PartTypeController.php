<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePartTypeRequest;
use App\Models\PartType;
use Illuminate\Http\JsonResponse;

class PartTypeController extends Controller
{
    public function store(StorePartTypeRequest $request): JsonResponse
    {
        $type = PartType::create([
            ...$request->validated(),
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Part type created successfully.',
            'data' => [
                'id' => $type->id,
                'name' => $type->name,
            ],
        ], 201);
    }
}