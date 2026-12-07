<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Models\Room;
use App\Services\RoomService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(
        protected RoomService $roomService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rooms = $this->roomService->getAll(
            $request->query('search'),
            $request->query('room_type'),
            $request->query('status'),
            $request->query('allow_multiclass')
        );

        return response()->json([
            'status' => 'success',
            'data' => $rooms,
        ]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = $this->roomService->create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Ruangan berhasil ditambahkan.',
            'data' => $room,
        ], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $room,
        ]);
    }

    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        $updated = $this->roomService->update($room, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Data ruangan berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        try {
            $this->roomService->delete($room);

            return response()->json([
                'status' => 'success',
                'message' => 'Ruangan berhasil dihapus.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() ?: 500);
        }
    }
}
