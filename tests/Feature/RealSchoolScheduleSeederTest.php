<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Services\ScheduleGeneratorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RealSchoolScheduleSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeders_populate_real_rooms_and_priority_subjects(): void
    {
        // 1. Verifikasi Data Ruangan
        $this->assertGreaterThanOrEqual(10, Room::count());

        $labKomp = Room::where('room_code', 'LAB-KOMP')->first();
        $this->assertNotNull($labKomp);
        $this->assertEquals('laboratorium', $labKomp->room_type);
        $this->assertFalse($labKomp->allow_multiclass);

        $lapangan = Room::where('room_code', 'LAP-UTAMA')->first();
        $this->assertNotNull($lapangan);
        $this->assertEquals('outdoor', $lapangan->room_type);
        $this->assertTrue($lapangan->allow_multiclass);

        // 2. Verifikasi Alokasi JP Penuh per Jenjang Kelas
        $classes = Classes::with(['grade', 'classSubjects.subject'])->get();
        $this->assertCount(6, $classes);

        foreach ($classes as $class) {
            $seq = $class->grade->sequence;
            $totalJp = $class->classSubjects->sum('total_jp');

            $expectedJp = match ($seq) {
                1, 2 => 42,
                3, 4 => 48,
                5, 6 => 54,
            };

            $this->assertEquals($expectedJp, $totalJp, "Kelas {$seq} total JP harus {$expectedJp}, didapat {$totalJp}");

            // Verifikasi Mapel Prioritas (Mapel Berat: MTK, BINDO, IPAS)
            foreach ($class->classSubjects as $cs) {
                $code = $cs->subject->subject_code;
                if (in_array($code, ['MTK', 'BINDO', 'IPAS'])) {
                    $this->assertTrue($cs->is_priority, "Mapel {$code} di kelas {$seq} harus berstatus is_priority = true");
                } else {
                    $this->assertFalse($cs->is_priority, "Mapel {$code} di kelas {$seq} harus berstatus is_priority = false");
                }

                // Verifikasi Keterkaitan Ruangan
                $this->assertNotNull($cs->room_id, "Mapel {$code} di kelas {$seq} harus terhubung dengan room_id");
            }
        }
    }

    public function test_cpsat_solver_generates_complete_schedule_without_empty_slots(): void
    {
        $academicYear = AcademicYear::where('is_active', true)->first();
        $this->assertNotNull($academicYear);

        // Pastikan staging bersih sebelum generate
        Schedule::where('academic_year_id', $academicYear->id)->delete();

        $generator = app(ScheduleGeneratorService::class);
        $result = $generator->generate($academicYear->id, null, 1);

        if ($result['unplaced_count'] > 0) {
            dump([
                'solver_status' => $result['solver_status'],
                'message' => $result['message'] ?? null,
                'solve_time' => $result['solve_time'] ?? null,
                'unplaced_count' => $result['unplaced_count'],
                'unplaced_summary' => collect($result['unplaced_blocks'])->map(fn ($b) => "Class {$b['class_id']}: {$b['subject_name']} (size {$b['size']})")->values()->all(),
            ]);
        }

        // Verifikasi tidak ada blok yang unplaced
        $this->assertEquals(0, $result['unplaced_count'], 'Tidak boleh ada jadwal yang tidak teralokasi (unplaced)');
        $this->assertContains($result['solver_status'], ['OPTIMAL', 'FEASIBLE']);

        $classes = Classes::with('grade')->get();

        foreach ($classes as $class) {
            $seq = $class->grade->sequence;
            $availableSlots = TimeSlot::where('time_slot_profile_id', $class->time_slot_profile_id)
                ->where('is_break', 0)
                ->count();

            $placedSchedules = Schedule::where('class_id', $class->id)
                ->where('academic_year_id', $academicYear->id)
                ->count();

            // Seluruh slot non-break harus terisi 100% tanpa ada yang kosong/bolong
            $this->assertEquals(
                $availableSlots,
                $placedSchedules,
                "Kelas {$seq} harus memiliki seluruh slot ({$availableSlots}) terisi penuh tanpa ada yang bolong!"
            );

            // Verifikasi tidak ada jadwal yang bolong di sela-sela jam pelajaran pada hari yang sama
            $daySlots = TimeSlot::where('time_slot_profile_id', $class->time_slot_profile_id)
                ->where('is_break', 0)
                ->get()
                ->groupBy('day');

            $classSchedules = Schedule::with('timeSlot')
                ->where('class_id', $class->id)
                ->where('academic_year_id', $academicYear->id)
                ->get()
                ->groupBy(fn ($s) => $s->timeSlot->day);

            foreach ($daySlots as $day => $slots) {
                $schedPeriods = $classSchedules->get($day, collect())->map(fn ($s) => $s->timeSlot->period_number)->sort()->values();
                if ($schedPeriods->isNotEmpty()) {
                    $minPeriod = $schedPeriods->first();
                    $maxPeriod = $schedPeriods->last();
                    foreach ($slots as $slot) {
                        if ($slot->period_number >= $minPeriod && $slot->period_number <= $maxPeriod) {
                            $this->assertTrue(
                                $schedPeriods->contains($slot->period_number),
                                "Terjadi jadwal bolong pada Kelas {$seq}, Hari {$day}, Jam ke-{$slot->period_number}!"
                            );
                        }
                    }
                }
            }
        }

        // Verifikasi tidak ada tabrakan ruangan eksklusif pada waktu yang sama
        $exclusiveRoomIds = Room::where('allow_multiclass', false)->pluck('id');
        $roomSchedules = Schedule::with('timeSlot')
            ->where('academic_year_id', $academicYear->id)
            ->whereIn('room_id', $exclusiveRoomIds)
            ->get()
            ->groupBy(fn ($s) => $s->room_id.'-'.$s->timeSlot->day.'-'.$s->timeSlot->period_number);

        foreach ($roomSchedules as $key => $grouped) {
            $this->assertLessThanOrEqual(
                1,
                $grouped->count(),
                "Ruangan eksklusif mengalami bentrok ganda pada slot {$key}"
            );
        }
    }
}
