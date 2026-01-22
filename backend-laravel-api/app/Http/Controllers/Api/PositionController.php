<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Position\StorePositionRequest;
use App\Http\Requests\Position\UpdatePositionRequest;
use App\Http\Resources\PositionResource;
use App\Models\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $positions = Position::orderBy('level', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => PositionResource::collection($positions)
        ]);
    }

    public function store(StorePositionRequest $request): JsonResponse
    {
        $position = Position::create($request->validated());

        return response()->json([
            'message' => 'Position created successfully',
            'data' => new PositionResource($position)
        ], 201);
    }

    public function show(Position $position): JsonResponse
    {
        return response()->json([
            'data' => new PositionResource($position->load('users'))
        ]);
    }

    public function update(UpdatePositionRequest $request, Position $position): JsonResponse
    {
        $position->update($request->validated());

        return response()->json([
            'message' => 'Position updated successfully',
            'data' => new PositionResource($position)
        ]);
    }

    public function destroy(Position $position): JsonResponse
    {
        // Check if position has users
        if ($position->users()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete position with existing users'
            ], 422);
        }

        $position->delete();

        return response()->json([
            'message' => 'Position deleted successfully'
        ]);
    }
}
