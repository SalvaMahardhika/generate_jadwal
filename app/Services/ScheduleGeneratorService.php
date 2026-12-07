<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\ClassSubjectTeacher;
use App\Models\PublishedSchedule;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\TimeSlot;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ScheduleGeneratorService
{
    public function __construct(
        protected CpSatScheduleService $cpSatService
    ) {}

    /**
     * Mencari slot waktu ekuivalen pada profil kelas sasaran dengan jaminan
     * tidak menimpa slot istirahat (is_break = false) untuk jam pelajaran KBM.
     */
    public function getEquivalentTimeSlot(TimeSlot $sourceSlot, ?int $targetProfileId): ?TimeSlot
    {
        if ($targetProfileId === null || $sourceSlot->time_slot_profile_id == $targetProfileId) {
            return TimeSlot::query()
                ->when($targetProfileId, fn ($q) => $q->where('time_slot_profile_id', $targetProfileId))
                ->where('day', $sourceSlot->day)
                ->where('period_number', $sourceSlot->period_number)
                ->first();
        }

        if ($sourceSlot->is_break) {
            $sourceBreakIndex = TimeSlot::where('time_slot_profile_id', $sourceSlot->time_slot_profile_id)
                ->where('day', $sourceSlot->day)
                ->where('is_break', true)
                ->where('period_number', '<=', $sourceSlot->period_number)
                ->count() - 1;

            return TimeSlot::where('time_slot_profile_id', $targetProfileId)
                ->where('day', $sourceSlot->day)
                ->where('is_break', true)
                ->orderBy('period_number', 'asc')
                ->skip(max(0, $sourceBreakIndex))
                ->first();
        }

        $sourceNonBreakIndex = TimeSlot::where('time_slot_profile_id', $sourceSlot->time_slot_profile_id)
            ->where('day', $sourceSlot->day)
            ->where('is_break', false)
            ->where('period_number', '<=', $sourceSlot->period_number)
            ->count() - 1;

        return TimeSlot::where('time_slot_profile_id', $targetProfileId)
            ->where('day', $sourceSlot->day)
            ->where('is_break', false)
            ->orderBy('period_number', 'asc')
            ->skip(max(0, $sourceNonBreakIndex))
            ->first();
    }

    /**
     * Memeriksa bentrok jadwal guru di kelas lain pada rentang waktu beririsan (Staging / Wizard).
     */
    public function checkTeacherConflict(
        int|array $teacherIds,
        int $timeSlotId,
        int $academicYearId,
        ?int $excludeScheduleId = null,
        bool $isJointSubject = false
    ): bool {
        $ids = is_array($teacherIds) ? $teacherIds : [$teacherIds];

        $targetSlot = TimeSlot::find($timeSlotId);
        if (! $targetSlot) {
            return false;
        }

        return Schedule::query()
            ->where('academic_year_id', $academicYearId)
            ->when($excludeScheduleId, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->whereHas('classSubjectTeacher', function ($q) use ($ids) {
                $q->whereIn('teacher_id', $ids);
            })
            ->whereHas('timeSlot', function ($q) use ($targetSlot) {
                $q->where('day', $targetSlot->day)
                    ->where('start_time', '<', $targetSlot->end_time)
                    ->where('end_time', '>', $targetSlot->start_time);
            })
            ->when($isJointSubject, function ($q) {
                $q->whereHas('classSubjectTeacher.classSubject.subject', function ($sq) {
                    $sq->where('is_joint_subject', false);
                });
            })
            ->exists();
    }

    /**
     * Memeriksa bentrok penggunaan ruangan pada rentang waktu beririsan.
     * Jika ruangan mengizinkan multi-kelas (allow_multiclass = true), maka tidak pernah bentrok.
     */
    public function checkRoomConflict(
        int $roomId,
        int $timeSlotId,
        int $academicYearId,
        ?int $excludeScheduleId = null
    ): bool {
        $room = Room::find($roomId);
        if (! $room || $room->allow_multiclass) {
            return false;
        }

        $targetSlot = TimeSlot::find($timeSlotId);
        if (! $targetSlot) {
            return false;
        }

        return Schedule::query()
            ->where('academic_year_id', $academicYearId)
            ->where('room_id', $roomId)
            ->when($excludeScheduleId, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->whereHas('timeSlot', function ($q) use ($targetSlot) {
                $q->where('day', $targetSlot->day)
                    ->where('start_time', '<', $targetSlot->end_time)
                    ->where('end_time', '>', $targetSlot->start_time);
            })
            ->exists();
    }

    /**
     * Menghitung keseimbangan (balance) beban JP mapel per kelas.
     */
    public function getClassBalance(int $classId, int $academicYearId, string $source = 'draft'): array
    {
        $classSubjects = ClassSubject::with(['subject', 'room', 'classSubjectTeachers.teacher'])
            ->where('class_id', $classId)
            ->get();

        $modelClass = $source === 'published' ? PublishedSchedule::class : Schedule::class;
        $balanceReport = [];

        foreach ($classSubjects as $cs) {
            $cstIds = $cs->classSubjectTeachers->pluck('id');

            $assignedJp = $modelClass::where('academic_year_id', $academicYearId)
                ->where('class_id', $classId)
                ->whereIn('class_subject_teacher_id', $cstIds)
                ->count();

            $targetJp = $cs->total_jp;
            $status = 'balanced';

            if ($assignedJp < $targetJp) {
                $status = 'under';
            } elseif ($assignedJp > $targetJp) {
                $status = 'over';
            }

            $balanceReport[] = [
                'class_subject_id' => $cs->id,
                'subject_code' => $cs->subject?->subject_code ?? '-',
                'subject_name' => $cs->subject?->subject_name ?? '-',
                'color_code' => $cs->subject?->color_code ?? '#cbd5e1',
                'is_priority' => (bool) $cs->is_priority,
                'room_id' => $cs->room_id,
                'room_name' => $cs->room?->room_name,
                'teachers' => $cs->classSubjectTeachers->map(fn ($cst) => $cst->teacher?->name)->filter()->join(', '),
                'target_jp' => $targetJp,
                'assigned_jp' => $assignedJp,
                'remaining_jp' => max(0, $targetJp - $assignedJp),
                'status' => $status,
            ];
        }

        return $balanceReport;
    }

    public function getTeacherMatrixData(int $teacherId, int $academicYearId, ?int $profileId = null, string $source = 'draft'): array
    {
        $teacher = Teacher::findOrFail($teacherId);
        $modelClass = $source === 'published' ? PublishedSchedule::class : Schedule::class;

        $schedules = $modelClass::with([
            'class.grade',
            'class.major',
            'class.timeSlotProfile',
            'classSubjectTeacher.classSubject.subject',
            'classSubjectTeacher.teacher',
            'timeSlot',
            'room',
        ])
            ->where('academic_year_id', $academicYearId)
            ->when($profileId, function ($q) use ($profileId) {
                $q->whereHas('timeSlot', fn ($ts) => $ts->where('time_slot_profile_id', $profileId));
            })
            ->whereHas('classSubjectTeacher', function ($q) use ($teacherId) {
                $q->where('teacher_id', $teacherId);
            })
            ->get()
            ->each(function ($item) use ($source) {
                if ($source === 'published') {
                    $item->setAttribute('status', 'published');
                }
            })
            ->keyBy('id');

        return [
            'teacher' => $teacher,
            'schedules' => $schedules,
            'total_assigned_jp' => $schedules->count(),
        ];
    }

    public function getMasterMatrixData(int $academicYearId, ?int $profileId = null, string $source = 'draft'): array
    {
        $classes = Classes::with(['grade', 'major', 'timeSlotProfile'])
            ->where('academic_year_id', $academicYearId)
            ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
            ->where('status', 'active')
            ->get();

        $modelClass = $source === 'published' ? PublishedSchedule::class : Schedule::class;

        $schedules = $modelClass::with([
            'classSubjectTeacher.classSubject.subject',
            'classSubjectTeacher.teacher',
            'timeSlot',
            'room',
        ])
            ->where('academic_year_id', $academicYearId)
            ->whereIn('class_id', $classes->pluck('id'))
            ->get()
            ->each(function ($item) use ($source) {
                if ($source === 'published') {
                    $item->setAttribute('status', 'published');
                }
            })
            ->groupBy('class_id');

        $matrix = [];
        foreach ($classes as $cls) {
            $matrix[$cls->id] = $schedules->get($cls->id, collect())->keyBy('time_slot_id');
        }

        return [
            'classes' => $classes,
            'matrix' => $matrix,
        ];
    }

    public function getRoomMatrixData(int $roomId, int $academicYearId, ?int $profileId = null, string $source = 'draft'): array
    {
        $room = Room::findOrFail($roomId);
        $modelClass = $source === 'published' ? PublishedSchedule::class : Schedule::class;

        $schedules = $modelClass::with([
            'class.grade',
            'class.major',
            'class.timeSlotProfile',
            'classSubjectTeacher.classSubject.subject',
            'classSubjectTeacher.teacher',
            'timeSlot',
            'room',
        ])
            ->where('academic_year_id', $academicYearId)
            ->where('room_id', $roomId)
            ->when($profileId, function ($q) use ($profileId) {
                $q->whereHas('timeSlot', fn ($ts) => $ts->where('time_slot_profile_id', $profileId));
            })
            ->get()
            ->each(function ($item) use ($source) {
                if ($source === 'published') {
                    $item->setAttribute('status', 'published');
                }
            });

        // Group by time_slot_id agar mendukung multi-kelas jika allow_multiclass = true
        $schedulesBySlot = $schedules->groupBy('time_slot_id');

        return [
            'room' => $room,
            'schedules_by_slot' => $schedulesBySlot,
            'schedules' => $schedules,
            'total_assigned_jp' => $schedules->count(),
        ];
    }

    private function calculateOptimalBlockSizes(int $totalJp, int $maxJpPerDay, int $profileId = 1, bool $isKokurikuler = false, bool $hasOddMorning = false): array
    {
        if ($totalJp <= 0) {
            return [];
        }

        // Untuk Kokurikuler (P5), utamakan blok projek besar (4 JP per sesi)
        if ($isKokurikuler) {
            if ($totalJp === 8) {
                return [4, 4];
            }
            if ($totalJp === 4) {
                return [4];
            }
        }

        // Profil 2 (SD Kelas 3-4): Terbagi oleh 2 istirahat menjadi segmen 4, 2, 2.
        // Jika tidak ada kegiatan rutin di Jam 1, semua blok harus berukuran genap (2 atau 4) agar pas dengan 4, 2, 2.
        // Jika ada kegiatan rutin di Jam 1 (1 JP), sisa sesi pagi menjadi 3 JP (ganjil), sehingga butuh blok 3 JP.
        if ($profileId === 2 && ! $hasOddMorning) {
            switch ($totalJp) {
                case 8:
                    return [4, 4];
                case 6:
                    return [4, 2];
                case 4:
                    return [2, 2];
                case 2:
                    return [2];
            }
        }

        // Profil 3 (SD Kelas 5-6): Untuk mata pelajaran 6 JP (PPKN), pecah menjadi [4, 2]
        // agar tidak menambah beban blok 3 yang melebihi kapasitas sore hari (6 slot sore per minggu).
        if ($profileId === 3 && $totalJp === 6) {
            return [4, 2];
        }

        switch ($totalJp) {
            case 10:
                return [3, 3, 2, 2];
            case 9:
                return [3, 3, 3];
            case 8:
                return [3, 3, 2];
            case 7:
                return [4, 3];
            case 6:
                return [3, 3];
            case 5:
                return [3, 2];
            case 4:
                return [2, 2];
            case 3:
                return [3];
            case 2:
                return [2];
            case 1:
                return [1];
            default:
                $blocks = [];
                $remaining = $totalJp;
                while ($remaining > 0) {
                    $chunk = min($remaining, $maxJpPerDay > 0 ? $maxJpPerDay : 3);
                    if ($chunk == 1 && count($blocks) > 0) {
                        $blocks[count($blocks) - 1] += 1;
                        $remaining -= 1;
                    } else {
                        $blocks[] = $chunk;
                        $remaining -= $chunk;
                    }
                }

                return $blocks;
        }
    }

    /**
     * Menjalankan auto-generate jadwal dengan engine terpilih (default: CP-SAT).
     */
    public function generate(
        int $academicYearId,
        ?int $classId = null,
        int $userId = 1,
        ?int $maxPeriodNumber = null,
        ?string $driver = null,
        bool $allowSaturday = true
    ): array {
        $driver = $driver ?? config('scheduler.driver', 'cpsat');

        if ($driver === 'cpsat') {
            try {
                return $this->cpSatService->generate($academicYearId, $classId, $userId, $maxPeriodNumber, $allowSaturday);
            } catch (Exception $e) {
                Log::warning('CP-SAT Solver gagal atau tidak tersedia, fallback ke algoritma heuristik: '.$e->getMessage());

                return $this->generateHeuristic($academicYearId, $classId, $userId, $maxPeriodNumber, $allowSaturday);
            }
        }

        return $this->generateHeuristic($academicYearId, $classId, $userId, $maxPeriodNumber, $allowSaturday);
    }

    /**
     * Algoritma Heuristik Greedy Bawaan (PHP Murni).
     */
    public function generateHeuristic(int $academicYearId, ?int $classId = null, int $userId = 1, ?int $maxPeriodNumber = null, bool $allowSaturday = true): array
    {
        return DB::transaction(function () use ($academicYearId, $classId, $userId, $maxPeriodNumber, $allowSaturday) {
            $classesQuery = Classes::with(['grade', 'timeSlotProfile'])
                ->where('academic_year_id', $academicYearId)
                ->where('status', 'active');

            if ($classId) {
                $classesQuery->where('id', $classId);
            }
            $classes = $classesQuery->get();

            if ($classes->isEmpty()) {
                throw new Exception('Tidak ada kelas aktif yang ditemukan untuk di-generate.', 404);
            }

            $teacherClassCounts = DB::table('class_subject_teachers')
                ->join('class_subjects', 'class_subjects.id', '=', 'class_subject_teachers.class_subject_id')
                ->select('class_subject_teachers.teacher_id', DB::raw('COUNT(DISTINCT class_subjects.class_id) as class_count'))
                ->groupBy('class_subject_teachers.teacher_id')
                ->pluck('class_count', 'teacher_id');

            Schedule::where('academic_year_id', $academicYearId)
                ->when($classId, fn ($q) => $q->where('class_id', $classId))
                ->where('is_locked', false)
                ->delete();

            $unplacedPool = [];

            foreach ($classes as $class) {
                $profileId = $class->time_slot_profile_id;

                $classTimeSlots = TimeSlot::where('is_break', false)
                    ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
                    ->when($maxPeriodNumber, fn ($q) => $q->where('period_number', '<=', $maxPeriodNumber))
                    ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
                    ->orderBy('period_number', 'asc')
                    ->get();

                $lockedSchedules = Schedule::where('academic_year_id', $academicYearId)
                    ->where('class_id', $class->id)
                    ->with('timeSlot')
                    ->get()
                    ->keyBy('time_slot_id');

                $hasStaticOnSaturday = $lockedSchedules->filter(function ($sched) use ($classTimeSlots) {
                    $slot = $sched->timeSlot ?? $classTimeSlots->firstWhere('id', $sched->time_slot_id);

                    return $slot && strtolower($slot->day) === 'sabtu';
                })->isNotEmpty();

                if (! $allowSaturday || $hasStaticOnSaturday) {
                    $classTimeSlots = $classTimeSlots->reject(fn ($ts) => strtolower($ts->day) === 'sabtu');
                }

                $slotsByDay = $classTimeSlots->groupBy('day');

                $classSubjects = ClassSubject::with(['classSubjectTeachers', 'subject', 'room'])
                    ->where('class_id', $class->id)
                    ->where('status', 'active')
                    ->get();

                $dailySubjectUsage = [];
                foreach ($lockedSchedules as $slotId => $sched) {
                    if ($sched->classSubjectTeacher) {
                        $slot = $classTimeSlots->firstWhere('id', $slotId);
                        if ($slot) {
                            $csId = $sched->classSubjectTeacher->class_subject_id;
                            $dailySubjectUsage[$slot->day][$csId] = ($dailySubjectUsage[$slot->day][$csId] ?? 0) + 1;
                        }
                    }
                }

                $blockPool = [];

                foreach ($classSubjects as $cs) {
                    if ($cs->classSubjectTeachers->isEmpty()) {
                        continue;
                    }

                    $subjectName = strtolower($cs->subject?->subject_name ?? '');
                    $isJointSubject = (bool) ($cs->subject?->is_joint_subject ?? false);
                    $isPjok = str_contains($subjectName, 'pjok') || str_contains($subjectName, 'olahraga');
                    $isPriority = (bool) ($cs->is_priority ?? false);
                    $roomId = $cs->room_id;
                    $room = $cs->room;
                    $isExclusiveRoom = ($roomId && (! $room || ! $room->allow_multiclass));

                    $isKokurikuler = str_contains($subjectName, 'kokurikuler') || str_contains($subjectName, 'p5');

                    foreach ($cs->classSubjectTeachers as $cst) {
                        $targetJpForThisTeacher = $cst->jp > 0 ? $cst->jp : $cs->total_jp;

                        $alreadyPlacedCount = $lockedSchedules->filter(function ($sched) use ($cst) {
                            return is_object($sched) && $sched->class_subject_teacher_id == $cst->id;
                        })->count();

                        $remainingToPlace = $targetJpForThisTeacher - $alreadyPlacedCount;
                        if ($remainingToPlace <= 0) {
                            continue;
                        }

                        $maxJpPerDay = ($cs->max_jp_per_day > 0) ? $cs->max_jp_per_day : $targetJpForThisTeacher;
                        $teacherId = $cst->teacher_id;
                        $isSpecialist = ($teacherClassCounts->get($teacherId, 1) > 1);

                        $profileId = (int) ($class->time_slot_profile_id ?? 1);
                        $hasOddMorning = $lockedSchedules->filter(function ($sched) {
                            return is_object($sched) && $sched->timeSlot && $sched->timeSlot->period_number === 1;
                        })->isNotEmpty();
                        $optimalBlocks = $this->calculateOptimalBlockSizes($remainingToPlace, $maxJpPerDay, $profileId, $isKokurikuler, $hasOddMorning);

                        foreach ($optimalBlocks as $blockSize) {
                            $blockPool[] = [
                                'class_subject_id' => $cs->id,
                                'class_subject_teacher_id' => $cst->id,
                                'teacher_id' => $teacherId,
                                'room_id' => $roomId,
                                'is_priority' => $isPriority,
                                'is_exclusive_room' => $isExclusiveRoom,
                                'max_jp_per_day' => $maxJpPerDay,
                                'size' => $blockSize,
                                'is_specialist' => $isSpecialist,
                                'is_joint_subject' => $isJointSubject,
                                'is_pjok' => $isPjok,
                                'random_weight' => rand(1, 1000),
                            ];
                        }
                    }
                }

                usort($blockPool, function ($a, $b) {
                    if ($a['is_pjok'] !== $b['is_pjok']) {
                        return $b['is_pjok'] <=> $a['is_pjok'];
                    }
                    if ($a['is_priority'] !== $b['is_priority']) {
                        return $b['is_priority'] <=> $a['is_priority'];
                    }
                    if ($a['is_exclusive_room'] !== $b['is_exclusive_room']) {
                        return $b['is_exclusive_room'] <=> $a['is_exclusive_room'];
                    }
                    if ($a['is_specialist'] !== $b['is_specialist']) {
                        return $b['is_specialist'] <=> $a['is_specialist'];
                    }
                    if ($a['size'] !== $b['size']) {
                        return $b['size'] <=> $a['size'];
                    }

                    return $a['random_weight'] <=> $b['random_weight'];
                });

                foreach ($blockPool as $block) {
                    $placed = $this->tryPlaceBlock(
                        $block,
                        $slotsByDay,
                        $lockedSchedules,
                        $dailySubjectUsage,
                        $academicYearId,
                        $class->id,
                        $userId
                    );

                    if (! $placed) {
                        $unplacedPool[] = [
                            'class_id' => $class->id,
                            'class_name' => $class->class_name,
                            'class_subject_id' => $block['class_subject_id'],
                            'size' => $block['size'],
                        ];
                    }
                }
            }

            return [
                'success' => true,
                'unplaced_count' => count($unplacedPool),
                'unplaced_details' => $unplacedPool,
            ];
        });
    }

    private function tryPlaceBlock(
        array $block,
        Collection $slotsByDay,
        Collection &$lockedSchedules,
        array &$dailySubjectUsage,
        int $academicYearId,
        int $classId,
        int $userId
    ): bool {
        $blockSize = $block['size'];
        $csId = $block['class_subject_id'];
        $teacherId = $block['teacher_id'];
        $roomId = $block['room_id'] ?? null;
        $isJointSubject = (bool) ($block['is_joint_subject'] ?? false);
        $isPjok = (bool) ($block['is_pjok'] ?? false);
        $isPriority = (bool) ($block['is_priority'] ?? false);

        $days = $slotsByDay->keys()->toArray();
        shuffle($days);

        // Jika mapel prioritas, coba terlebih dahulu di jam awal (period <= 4).
        // Jika tidak berhasil, fallback ke pass kedua (seluruh jam).
        $passes = $isPriority ? [true, false] : [false];

        foreach ($passes as $requireEarlyPeriod) {
            foreach ($days as $day) {
                if (isset($dailySubjectUsage[$day][$csId]) && $dailySubjectUsage[$day][$csId] > 0) {
                    continue;
                }

                $daySlots = $slotsByDay->get($day, collect())->values();
                $slotCount = $daySlots->count();

                if ($slotCount < $blockSize) {
                    continue;
                }

                for ($i = 0; $i <= $slotCount - $blockSize; $i++) {
                    $firstSlot = $daySlots->get($i);

                    if ($isPjok && $firstSlot->period_number > 4) {
                        break;
                    }

                    if ($requireEarlyPeriod && $firstSlot->period_number > 4) {
                        break;
                    }

                    $candidateSlots = [];
                    $canPlace = true;

                    for ($k = 0; $k < $blockSize; $k++) {
                        $slot = $daySlots->get($i + $k);

                        if ($lockedSchedules->has($slot->id)) {
                            $canPlace = false;
                            break;
                        }

                        if ($this->checkTeacherConflict($teacherId, $slot->id, $academicYearId, null, $isJointSubject)) {
                            $canPlace = false;
                            break;
                        }

                        if ($roomId && $this->checkRoomConflict($roomId, $slot->id, $academicYearId)) {
                            $canPlace = false;
                            break;
                        }

                        $candidateSlots[] = $slot;
                    }

                    if ($canPlace) {
                        foreach ($candidateSlots as $slot) {
                            $createdSchedule = Schedule::create([
                                'academic_year_id' => $academicYearId,
                                'class_id' => $classId,
                                'time_slot_id' => $slot->id,
                                'class_subject_teacher_id' => $block['class_subject_teacher_id'],
                                'room_id' => $roomId,
                                'is_locked' => false,
                                'status' => 'draft',
                                'created_by' => $userId,
                            ]);

                            $lockedSchedules->put($slot->id, $createdSchedule);
                        }

                        $dailySubjectUsage[$day][$csId] = ($dailySubjectUsage[$day][$csId] ?? 0) + $blockSize;

                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function lockSlot(array $data, int $userId): Schedule
    {
        return DB::transaction(function () use ($data, $userId) {
            $schedule = Schedule::firstOrNew([
                'academic_year_id' => $data['academic_year_id'],
                'class_id' => $data['class_id'],
                'time_slot_id' => $data['time_slot_id'],
            ]);

            $schedule->is_locked = $data['is_locked'];
            $schedule->custom_activity = $data['custom_activity'] ?? null;
            $schedule->class_subject_teacher_id = $data['class_subject_teacher_id'] ?? null;
            if (array_key_exists('room_id', $data)) {
                $schedule->room_id = $data['room_id'];
            }
            $schedule->status = 'draft';
            $schedule->created_by = $userId;
            $schedule->save();

            return $schedule->load(['timeSlot', 'room', 'classSubjectTeacher.classSubject.subject', 'classSubjectTeacher.teacher']);
        });
    }

    public function manualAssign(array $data, int $userId): ?Schedule
    {
        $applyToAll = ! empty($data['apply_to_all_profiles']) || ! empty($data['apply_to_all_classes']);

        if (empty($data['class_subject_teacher_id']) && empty($data['custom_activity'])) {
            $this->clearSlot(
                $data['academic_year_id'],
                $data['class_id'],
                $data['time_slot_id'],
                $applyToAll
            );

            return null;
        }

        $sourceSlot = TimeSlot::findOrFail($data['time_slot_id']);
        $sourceClass = Classes::findOrFail($data['class_id']);

        if ($applyToAll) {
            $targetClasses = Classes::where('academic_year_id', $data['academic_year_id'])
                ->where('time_slot_profile_id', $sourceClass->time_slot_profile_id)
                ->where('status', 'active')
                ->get();
        } else {
            $targetClasses = Classes::where('id', $data['class_id'])->get();
        }

        $targetCstMap = [];
        if (! empty($data['class_subject_teacher_id'])) {
            $sourceCst = ClassSubjectTeacher::with(['teacher', 'classSubject.subject'])->findOrFail($data['class_subject_teacher_id']);

            foreach ($targetClasses as $targetClass) {
                if ($targetClass->id == $data['class_id']) {
                    $targetCstMap[$targetClass->id] = $sourceCst;
                } else {
                    $foundCst = ClassSubjectTeacher::with(['teacher', 'classSubject.subject'])
                        ->whereHas('classSubject', function ($q) use ($targetClass, $sourceCst) {
                            $q->where('class_id', $targetClass->id)
                                ->where('subject_id', $sourceCst->classSubject->subject_id);
                        })
                        ->where('teacher_id', $sourceCst->teacher_id)
                        ->first();

                    if (! $foundCst) {
                        $foundCst = ClassSubjectTeacher::with(['teacher', 'classSubject.subject'])
                            ->whereHas('classSubject', function ($q) use ($targetClass, $sourceCst) {
                                $q->where('class_id', $targetClass->id)
                                    ->where('subject_id', $sourceCst->classSubject->subject_id);
                            })->first();
                    }

                    $targetCstMap[$targetClass->id] = $foundCst;
                }
            }
        }

        // Tentukan ruangan yang akan digunakan:
        // Jika request secara eksplisit menyertakan 'room_id' (bisa integer atau null), gunakan itu.
        // Jika tidak, fallback ke default room_id pada class_subject.
        $targetRoomId = array_key_exists('room_id', $data)
            ? $data['room_id']
            : ($sourceCst->classSubject->room_id ?? null);

        foreach ($targetClasses as $targetClass) {
            $targetSlot = $this->getEquivalentTimeSlot($sourceSlot, $targetClass->time_slot_profile_id);

            if (! $targetSlot) {
                continue;
            }

            $targetCst = $targetCstMap[$targetClass->id] ?? null;

            $existingSchedule = Schedule::where('academic_year_id', $data['academic_year_id'])
                ->where('class_id', $targetClass->id)
                ->where('time_slot_id', $targetSlot->id)
                ->first();

            $excludeId = $existingSchedule?->id;

            // Validasi bentrok ruangan non-multiclass
            if ($targetRoomId) {
                $hasRoomConflict = $this->checkRoomConflict(
                    $targetRoomId,
                    $targetSlot->id,
                    $data['academic_year_id'],
                    $excludeId
                );

                if ($hasRoomConflict) {
                    $room = Room::find($targetRoomId);
                    $roomName = $room?->room_name ?? 'Ruangan';
                    throw new Exception("Gagal assign manual: Ruangan {$roomName} sudah digunakan oleh kelas lain pada slot waktu ini (ruangan tidak mengizinkan multi-kelas).", 422);
                }
            }

            if ($targetCst) {
                if ($targetCst->teacher_id) {
                    $isJointSubject = (bool) ($targetCst->classSubject?->subject?->is_joint_subject ?? false);

                    $hasConflict = $this->checkTeacherConflict(
                        $targetCst->teacher_id,
                        $targetSlot->id,
                        $data['academic_year_id'],
                        $excludeId,
                        $isJointSubject
                    );

                    if ($hasConflict) {
                        $teacherName = $targetCst->teacher?->name ?? 'Guru';
                        throw new Exception("Gagal assign manual: {$teacherName} sedang mengajar di kelas lain pada slot/rentang waktu ini.", 422);
                    }
                }

                $maxTeacherJp = $targetCst->jp > 0 ? $targetCst->jp : ($targetCst->classSubject?->total_jp ?? 0);

                $currentAssignedCount = Schedule::where('academic_year_id', $data['academic_year_id'])
                    ->where('class_id', $targetClass->id)
                    ->where('class_subject_teacher_id', $targetCst->id)
                    ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                    ->count();

                if ($currentAssignedCount >= $maxTeacherJp) {
                    $teacherName = $targetCst->teacher?->name ?? 'Guru';
                    $subjectName = $targetCst->classSubject?->subject?->subject_name ?? 'Mata Pelajaran';
                    throw new Exception("Gagal assign manual: {$teacherName} sudah mencapai batas maksimal alokasi mengajar untuk {$subjectName} ({$maxTeacherJp} JP).", 422);
                }
            }
        }

        return DB::transaction(function () use ($data, $targetClasses, $sourceSlot, $targetCstMap, $targetRoomId, $userId) {
            $isLocked = array_key_exists('is_locked', $data)
                ? (bool) $data['is_locked']
                : true;

            $currentSchedule = null;

            foreach ($targetClasses as $targetClass) {
                $targetSlot = $this->getEquivalentTimeSlot($sourceSlot, $targetClass->time_slot_profile_id);

                if (! $targetSlot) {
                    continue;
                }

                $targetCst = $targetCstMap[$targetClass->id] ?? null;

                $schedule = Schedule::updateOrCreate(
                    [
                        'academic_year_id' => $data['academic_year_id'],
                        'class_id' => $targetClass->id,
                        'time_slot_id' => $targetSlot->id,
                    ],
                    [
                        'class_subject_teacher_id' => $targetCst?->id,
                        'room_id' => $targetRoomId,
                        'custom_activity' => $data['custom_activity'] ?? null,
                        'is_locked' => $isLocked,
                        'status' => 'draft',
                        'created_by' => $userId,
                    ]
                );

                if ($targetClass->id == $data['class_id']) {
                    $currentSchedule = $schedule;
                }
            }

            return $currentSchedule ? $currentSchedule->load(['timeSlot', 'room', 'classSubjectTeacher.classSubject.subject', 'classSubjectTeacher.teacher']) : null;
        });
    }

    public function clearSlot(int $academicYearId, int $classId, int $timeSlotId, bool $clearAllClasses = false): bool
    {
        if (! $clearAllClasses) {
            return Schedule::where('academic_year_id', $academicYearId)
                ->where('class_id', $classId)
                ->where('time_slot_id', $timeSlotId)
                ->delete() > 0;
        }

        $sourceSlot = TimeSlot::find($timeSlotId);
        if (! $sourceSlot) {
            return false;
        }

        $sourceClass = Classes::find($classId);
        $profileId = $sourceClass ? $sourceClass->time_slot_profile_id : $sourceSlot->time_slot_profile_id;

        $targetClasses = Classes::where('academic_year_id', $academicYearId)
            ->where('time_slot_profile_id', $profileId)
            ->where('status', 'active')
            ->get();

        if ($targetClasses->isEmpty()) {
            return false;
        }

        $targetClassIds = $targetClasses->pluck('id')->toArray();
        $equivalentSlotIds = [];

        foreach ($targetClasses as $cls) {
            $eqSlot = $this->getEquivalentTimeSlot($sourceSlot, $cls->time_slot_profile_id);
            if ($eqSlot) {
                $equivalentSlotIds[] = $eqSlot->id;
            }
        }

        return Schedule::where('academic_year_id', $academicYearId)
            ->whereIn('class_id', $targetClassIds)
            ->whereIn('time_slot_id', $equivalentSlotIds)
            ->delete() > 0;
    }

    public function reset(int $academicYearId, ?int $classId = null, bool $keepLocked = false): int
    {
        return Schedule::where('academic_year_id', $academicYearId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($keepLocked, fn ($q) => $q->where('is_locked', false))
            ->delete();
    }

    public function resetSchedule(int $academicYearId, ?int $classId = null, bool $keepLocked = false): int
    {
        return $this->reset($academicYearId, $classId, $keepLocked);
    }

    /**
     * Mempublikasikan jadwal dari tabel staging (schedules) ke tabel resmi (published_schedules).
     * Jika jadwal resmi sudah ada dan $force = false, kembalikan flag konfirmasi ke frontend.
     */
    public function publish(int $academicYearId, ?int $classId = null, bool $force = false, int $userId = 1): array
    {
        $draftQuery = Schedule::where('academic_year_id', $academicYearId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId));

        $draftSchedules = $draftQuery->get();

        if ($draftSchedules->isEmpty()) {
            throw new Exception('Tidak ada jadwal di Wizard yang dapat dipublikasikan.', 422);
        }

        $existingPublishedCount = PublishedSchedule::where('academic_year_id', $academicYearId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->count();

        if ($existingPublishedCount > 0 && ! $force) {
            return [
                'requires_confirmation' => true,
                'existing_count' => $existingPublishedCount,
                'published_count' => 0,
            ];
        }

        return DB::transaction(function () use ($academicYearId, $classId, $draftSchedules, $userId) {
            // Hapus jadwal resmi lama yang terdampak sebelum menyalin draft baru
            PublishedSchedule::where('academic_year_id', $academicYearId)
                ->when($classId, fn ($q) => $q->where('class_id', $classId))
                ->delete();

            $now = now();
            $rowsToInsert = $draftSchedules->map(function ($item) use ($userId, $now) {
                return [
                    'academic_year_id' => $item->academic_year_id,
                    'class_id' => $item->class_id,
                    'time_slot_id' => $item->time_slot_id,
                    'class_subject_teacher_id' => $item->class_subject_teacher_id,
                    'room_id' => $item->room_id,
                    'is_locked' => (bool) $item->is_locked,
                    'custom_activity' => $item->custom_activity,
                    'created_by' => $item->created_by ?? $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })->toArray();

            foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                PublishedSchedule::insert($chunk);
            }

            return [
                'requires_confirmation' => false,
                'existing_count' => 0,
                'published_count' => count($rowsToInsert),
            ];
        });
    }

    /**
     * Menghapus seluruh jadwal resmi pada tahun ajaran terkait dari tabel published_schedules.
     * Jadwal draft di tabel schedules (Wizard) tetap aman dan tidak tersentuh.
     */
    public function deletePublished(int $academicYearId): int
    {
        return PublishedSchedule::where('academic_year_id', $academicYearId)->delete();
    }
}
