<?php

namespace App\Services;

use App\Models\Room;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class RoomService
{
    public function getAll(
        ?string $search = null,
        ?string $roomType = null,
        ?string $status = null,
        mixed $allowMulticlass = null
    ): Collection {
        return Room::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('room_name', 'like', "%{$search}%")
                        ->orWhere('room_code', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($roomType, fn ($query) => $query->where('room_type', $roomType))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when(! is_null($allowMulticlass) && $allowMulticlass !== '', function ($query) use ($allowMulticlass) {
                $query->where('allow_multiclass', filter_var($allowMulticlass, FILTER_VALIDATE_BOOLEAN));
            })
            ->orderBy('room_name', 'asc')
            ->get();
    }

    public function create(array $data): Room
    {
        return Room::create($data);
    }

    public function update(Room $room, array $data): Room
    {
        $room->update($data);

        return $room->fresh();
    }

    public function delete(Room $room): bool
    {
        if ($room->classSubjects()->exists()) {
            throw new Exception('Tidak dapat menghapus ruangan yang sedang digunakan pada plotting mata pelajaran.', 422);
        }

        if ($room->schedules()->exists() || $room->publishedSchedules()->exists()) {
            throw new Exception('Tidak dapat menghapus ruangan yang sudah memiliki jadwal terdaftar.', 422);
        }

        return $room->delete();
    }
}
