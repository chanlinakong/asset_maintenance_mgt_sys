<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePartUnitRequest;
use App\Models\PartUnit;
use Illuminate\Http\JsonResponse;

class PartUnitController extends Controller
{
    public function store(StorePartUnitRequest $request): JsonResponse
    {
        $unit = PartUnit::create([
            ...$request->validated(),
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Unit created successfully.',
            'data' => [
                'id' => $unit->id,
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
            ],
        ], 201);
    }
}