<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class CpSatScheduleService
{
    /**
     * Memecah total JP mata pelajaran menjadi ukuran blok yang optimal (2-2, 3-2, 3, 2, dll.)
     */
    public function calculateOptimalBlockSizes(int $totalJp, int $maxJpPerDay, int $profileId = 1, bool $isKokurikuler = false, bool $hasOddMorning = false): array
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
     * Menjalankan penjadwalan menggunakan engine Google OR-Tools CP-SAT.
     */
    public function generate(
        int $academicYearId,
        ?int $classId = null,
        int $userId = 1,
        ?int $maxPeriodNumber = null,
        bool $allowSaturday = true
    ): array {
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

            // Hapus jadwal draft lama yang belum dikunci pada kelas sasaran
            Schedule::where('academic_year_id', $academicYearId)
                ->when($classId, fn ($q) => $q->where('class_id', $classId))
                ->where('is_locked', false)
                ->delete();

            // Ambil semua time slots yang relevan
            $profileIds = $classes->pluck('time_slot_profile_id')->filter()->unique()->values();
            $timeSlots = TimeSlot::query()
                ->when($profileIds->isNotEmpty(), fn ($q) => $q->whereIn('time_slot_profile_id', $profileIds))
                ->when($maxPeriodNumber, fn ($q) => $q->where('period_number', '<=', $maxPeriodNumber))
                ->get();

            // Ambil data ruangan aktif
            $rooms = Room::where('status', 'active')->get();

            // Ambil jadwal yang terkunci
            // Jika generate 1 kelas: jadwal kelas lain dianggap terkunci (tidak boleh ditabrak)
            // Jika generate semua kelas: hanya slot yang explicitly dikunci (is_locked = true)
            $lockedSchedules = Schedule::with(['classSubjectTeacher', 'timeSlot'])
                ->where('academic_year_id', $academicYearId)
                ->when($classId, function ($q) use ($classId) {
                    $q->where(function ($sub) use ($classId) {
                        $sub->where('class_id', '!=', $classId)
                            ->orWhere('is_locked', true);
                    });
                }, function ($q) {
                    $q->where('is_locked', true);
                })
                ->get();

            // Bangun daftar blok pengajaran yang harus dijadwalkan
            $blocks = [];
            $blockIdCounter = 1;

            foreach ($classes as $class) {
                $classLocked = $lockedSchedules->where('class_id', $class->id);
                $hasOddMorning = $classLocked->filter(function ($sched) {
                    return $sched->timeSlot && $sched->timeSlot->period_number === 1;
                })->isNotEmpty();

                $classSubjects = ClassSubject::with(['classSubjectTeachers', 'subject', 'room'])
                    ->where('class_id', $class->id)
                    ->where('status', 'active')
                    ->get();

                foreach ($classSubjects as $cs) {
                    if ($cs->classSubjectTeachers->isEmpty()) {
                        continue;
                    }

                    $subjectName = strtolower($cs->subject?->subject_name ?? '');
                    $isJointSubject = (bool) ($cs->subject?->is_joint_subject ?? false);
                    $isPjok = str_contains($subjectName, 'pjok') || str_contains($subjectName, 'olahraga');
                    $isPriority = (bool) ($cs->is_priority ?? false);
                    $roomId = $cs->room_id;

                    $isKokurikuler = str_contains($subjectName, 'kokurikuler') || str_contains($subjectName, 'p5');

                    foreach ($cs->classSubjectTeachers as $cst) {
                        $targetJp = $cst->jp > 0 ? $cst->jp : $cs->total_jp;

                        // Hitung yang sudah ditempatkan di slot terkunci
                        $alreadyPlacedCount = $classLocked->filter(function ($sched) use ($cst) {
                            return $sched->class_subject_teacher_id == $cst->id;
                        })->count();

                        $remainingToPlace = $targetJp - $alreadyPlacedCount;
                        if ($remainingToPlace <= 0) {
                            continue;
                        }

                        $maxJpPerDay = ($cs->max_jp_per_day > 0) ? $cs->max_jp_per_day : $targetJp;
                        $profileId = (int) ($class->time_slot_profile_id ?? 1);
                        $optimalBlocks = $this->calculateOptimalBlockSizes($remainingToPlace, $maxJpPerDay, $profileId, $isKokurikuler, $hasOddMorning);

                        foreach ($optimalBlocks as $blockSize) {
                            $blocks[] = [
                                'id' => $blockIdCounter++,
                                'class_id' => $class->id,
                                'class_subject_id' => $cs->id,
                                'class_subject_teacher_id' => $cst->id,
                                'teacher_id' => $cst->teacher_id,
                                'room_id' => $roomId,
                                'size' => $blockSize,
                                'is_priority' => $isPriority,
                                'is_pjok' => $isPjok,
                                'is_joint_subject' => $isJointSubject,
                                'max_jp_per_day' => $maxJpPerDay,
                                'subject_name' => $cs->subject?->subject_name ?? '',
                            ];
                        }
                    }
                }
            }

            // Jika tidak ada blok yang perlu dijadwalkan
            if (empty($blocks)) {
                return [
                    'placed_count' => 0,
                    'unplaced_count' => 0,
                    'unplaced_blocks' => [],
                    'solver_status' => 'OPTIMAL',
                    'solve_time' => 0,
                    'message' => 'Semua mata pelajaran sudah terisi atau terkunci.',
                ];
            }

            // Siapkan payload JSON untuk skrip Python CP-SAT
            $payload = [
                'classes' => $classes->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->class_name,
                    'time_slot_profile_id' => $c->time_slot_profile_id,
                ])->values()->toArray(),
                'time_slots' => $timeSlots->map(fn ($s) => [
                    'id' => $s->id,
                    'time_slot_profile_id' => $s->time_slot_profile_id,
                    'day' => strtolower($s->day),
                    'period_number' => (int) $s->period_number,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'is_break' => (bool) $s->is_break,
                ])->values()->toArray(),
                'rooms' => $rooms->map(fn ($r) => [
                    'id' => $r->id,
                    'room_name' => $r->room_name,
                    'allow_multiclass' => (bool) $r->allow_multiclass,
                ])->values()->toArray(),
                'blocks' => $blocks,
                'locked_schedules' => $lockedSchedules->map(fn ($ls) => [
                    'class_id' => $ls->class_id,
                    'time_slot_id' => $ls->time_slot_id,
                    'teacher_id' => $ls->classSubjectTeacher?->teacher_id,
                    'room_id' => $ls->room_id,
                    'custom_activity' => $ls->custom_activity,
                    'is_locked' => (bool) $ls->is_locked,
                ])->values()->toArray(),
                'options' => [
                    'max_time_seconds' => (int) config('scheduler.timeout', 30),
                    'num_workers' => (int) config('scheduler.num_workers', 8),
                    'max_period_number' => $maxPeriodNumber,
                    'allow_saturday' => (bool) $allowSaturday,
                ],
            ];

            // Tulis file sementara dan eksekusi Python CP-SAT Solver
            $pythonPath = config('scheduler.python_path', 'python');
            $solverScript = config('scheduler.solver_script', base_path('scripts/scheduler_solver.py'));

            $tempIn = tempnam(sys_get_temp_dir(), 'sched_in_').'.json';
            $tempOut = tempnam(sys_get_temp_dir(), 'sched_out_').'.json';

            try {
                file_put_contents($tempIn, json_encode($payload, JSON_PRETTY_PRINT));

                $timeout = (int) config('scheduler.timeout', 30) + 15;
                $process = new Process([$pythonPath, $solverScript, '--input='.$tempIn, '--output='.$tempOut]);
                $process->setTimeout($timeout);
                $process->run();

                if (! $process->isSuccessful() || ! file_exists($tempOut)) {
                    $errorMsg = $process->getErrorOutput() ?: $process->getOutput();
                    Log::error('CP-SAT Solver Execution Error: '.$errorMsg);
                    throw new Exception('Gagal menjalankan solver Google OR-Tools CP-SAT: '.($errorMsg ?: 'Proses solver terhenti tanpa output.'));
                }

                $outputData = json_decode(file_get_contents($tempOut), true);

                if (! $outputData || ! isset($outputData['status'])) {
                    throw new Exception('Format respon dari solver Google OR-Tools tidak valid.');
                }

                if ($outputData['status'] === 'FAILED') {
                    throw new Exception($outputData['message'] ?? 'Solver CP-SAT tidak dapat menemukan solusi yang valid.');
                }

                // Simpan jadwal yang berhasil diletakkan ke database
                $now = now();
                $placedList = $outputData['placed'] ?? [];
                $rowsToInsert = [];

                foreach ($placedList as $p) {
                    $rowsToInsert[] = [
                        'academic_year_id' => $academicYearId,
                        'class_id' => $p['class_id'],
                        'time_slot_id' => $p['time_slot_id'],
                        'class_subject_teacher_id' => $p['class_subject_teacher_id'],
                        'room_id' => $p['room_id'] ?? null,
                        'is_locked' => false,
                        'status' => 'draft',
                        'created_by' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                    Schedule::insert($chunk);
                }

                return [
                    'placed_count' => count($rowsToInsert),
                    'unplaced_count' => (int) ($outputData['unplaced_count'] ?? 0),
                    'unplaced_blocks' => $outputData['unplaced_blocks'] ?? [],
                    'solver_status' => $outputData['solver_status'] ?? 'OPTIMAL',
                    'solve_time' => $outputData['solve_time'] ?? 0,
                    'message' => $outputData['message'] ?? 'Jadwal berhasil di-generate secara optimal dengan Google OR-Tools CP-SAT.',
                ];
            } finally {
                @unlink($tempIn);
                @unlink($tempOut);
            }
        });
    }
}
