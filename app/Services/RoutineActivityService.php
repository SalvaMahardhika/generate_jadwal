<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\RoutineActivity;
use App\Models\Schedule;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RoutineActivityService
{
    /**
     * Mengambil seluruh kegiatan rutin pada tahun ajaran tertentu.
     */
    public function getByAcademicYear(int $academicYearId): Collection
    {
        return RoutineActivity::with(['room', 'grade'])
            ->where('academic_year_id', $academicYearId)
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Menyimpan kegiatan rutin baru dan langsung menyinkronkannya ke jadwal draft (schedules).
     */
    public function create(array $data, int $userId = 1): RoutineActivity
    {
        return DB::transaction(function () use ($data, $userId) {
            $activity = RoutineActivity::create([
                'academic_year_id' => $data['academic_year_id'],
                'activity_name' => $data['activity_name'],
                'days' => $data['days'],
                'start_period' => (int) $data['start_period'],
                'end_period' => (int) ($data['end_period'] ?? $data['start_period']),
                'room_id' => $data['room_id'] ?? null,
                'target_type' => $data['target_type'] ?? 'all',
                'grade_id' => $data['grade_id'] ?? null,
                'class_ids' => $data['class_ids'] ?? null,
                'is_locked' => $data['is_locked'] ?? true,
            ]);

            $this->syncToSchedules($activity, $userId);

            return $activity->load(['room', 'grade']);
        });
    }

    /**
     * Memperbarui kegiatan rutin yang sudah ada dan memperbarui slot jadwalnya.
     */
    public function update(RoutineActivity $activity, array $data, int $userId = 1): RoutineActivity
    {
        return DB::transaction(function () use ($activity, $data, $userId) {
            // Hapus slot lama sebelum menerapkan perubahan baru
            $this->clearFromSchedules($activity);

            $activity->update([
                'activity_name' => $data['activity_name'],
                'days' => $data['days'],
                'start_period' => (int) $data['start_period'],
                'end_period' => (int) ($data['end_period'] ?? $data['start_period']),
                'room_id' => $data['room_id'] ?? null,
                'target_type' => $data['target_type'] ?? 'all',
                'grade_id' => $data['grade_id'] ?? null,
                'class_ids' => $data['class_ids'] ?? null,
                'is_locked' => $data['is_locked'] ?? true,
            ]);

            $this->syncToSchedules($activity, $userId);

            return $activity->load(['room', 'grade']);
        });
    }

    /**
     * Menghapus kegiatan rutin dan membersihkan slotnya dari tabel jadwal.
     */
    public function delete(RoutineActivity $activity): bool
    {
        return DB::transaction(function () use ($activity) {
            $this->clearFromSchedules($activity);

            return $activity->delete();
        });
    }

    /**
     * Mendapatkan daftar kelas yang terdampak oleh kegiatan rutin ini.
     */
    public function getTargetClasses(RoutineActivity $activity): Collection
    {
        if ($activity->target_type === 'grade' && $activity->grade_id) {
            return Classes::where('academic_year_id', $activity->academic_year_id)
                ->where('grade_id', $activity->grade_id)
                ->where('status', 'active')
                ->get();
        }

        if ($activity->target_type === 'classes' && ! empty($activity->class_ids)) {
            return Classes::where('academic_year_id', $activity->academic_year_id)
                ->whereIn('id', $activity->class_ids)
                ->where('status', 'active')
                ->get();
        }

        // Default 'all'
        return Classes::where('academic_year_id', $activity->academic_year_id)
            ->where('status', 'active')
            ->get();
    }

    /**
     * Menanamkan kegiatan rutin ke tabel schedules sebagai slot terkunci (is_locked = true).
     */
    public function syncToSchedules(RoutineActivity $activity, int $userId = 1): void
    {
        $classes = $this->getTargetClasses($activity);
        $days = (array) $activity->days;
        $startPeriod = $activity->start_period;
        $endPeriod = $activity->end_period;

        foreach ($classes as $class) {
            $profileId = $class->time_slot_profile_id;

            foreach ($days as $day) {
                for ($p = $startPeriod; $p <= $endPeriod; $p++) {
                    $slot = TimeSlot::query()
                        ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
                        ->where('day', strtolower($day))
                        ->where('period_number', $p)
                        ->where('is_break', false)
                        ->first();

                    if (! $slot) {
                        continue;
                    }

                    Schedule::updateOrCreate(
                        [
                            'academic_year_id' => $activity->academic_year_id,
                            'class_id' => $class->id,
                            'time_slot_id' => $slot->id,
                        ],
                        [
                            'custom_activity' => $activity->activity_name,
                            'room_id' => $activity->room_id,
                            'is_locked' => (bool) $activity->is_locked,
                            'class_subject_teacher_id' => null,
                            'status' => 'draft',
                            'created_by' => $userId,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Menghapus slot jadwal yang terisi kegiatan rutin ini.
     */
    public function clearFromSchedules(RoutineActivity $activity): void
    {
        $classes = $this->getTargetClasses($activity);
        $days = (array) $activity->days;
        $startPeriod = $activity->start_period;
        $endPeriod = $activity->end_period;

        $classIds = $classes->pluck('id')->toArray();

        foreach ($classes as $class) {
            $profileId = $class->time_slot_profile_id;

            foreach ($days as $day) {
                for ($p = $startPeriod; $p <= $endPeriod; $p++) {
                    $slot = TimeSlot::query()
                        ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
                        ->where('day', strtolower($day))
                        ->where('period_number', $p)
                        ->first();

                    if ($slot) {
                        Schedule::where('academic_year_id', $activity->academic_year_id)
                            ->where('class_id', $class->id)
                            ->where('time_slot_id', $slot->id)
                            ->where('custom_activity', $activity->activity_name)
                            ->delete();
                    }
                }
            }
        }
    }

    /**
     * Menyinkronkan seluruh kegiatan rutin yang aktif pada tahun ajaran ke tabel schedules.
     */
    public function syncAllToSchedules(int $academicYearId, ?int $classId = null, int $userId = 1): int
    {
        $activities = RoutineActivity::where('academic_year_id', $academicYearId)->get();
        $count = 0;

        foreach ($activities as $activity) {
            $this->syncToSchedules($activity, $userId);
            $count++;
        }

        return $count;
    }
}
