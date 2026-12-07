<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\ScheduleGeneratorService;
use Exception;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ScheduleRoomConflictTest extends TestCase
{
    use DatabaseTransactions;

    public function test_room_conflict_check_detects_conflict_for_single_class_room(): void
    {
        $service = app(ScheduleGeneratorService::class);

        $room = Room::create([
            'room_code' => 'LAB-EXCL',
            'room_name' => 'Lab Komputer Eksklusif',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::first() ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'odd',
            'is_active' => true,
        ]);

        $slot = TimeSlot::first();
        $class = Classes::first();

        // Create an existing schedule in this room
        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
            'is_locked' => false,
            'status' => 'draft',
            'created_by' => 1,
        ]);

        // Conflict should be detected on the same slot
        $hasConflict = $service->checkRoomConflict($room->id, $slot->id, $academicYear->id);
        $this->assertTrue($hasConflict);
    }

    public function test_room_conflict_check_ignores_conflict_for_multiclass_room(): void
    {
        $service = app(ScheduleGeneratorService::class);

        $room = Room::create([
            'room_code' => 'AULA-MULTI',
            'room_name' => 'Aula Serbaguna Multiclass',
            'room_type' => 'khusus',
            'allow_multiclass' => true,
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::first();
        $slot = TimeSlot::first();
        $class = Classes::first();

        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
            'is_locked' => false,
            'status' => 'draft',
            'created_by' => 1,
        ]);

        // Multiclass room should NEVER report conflict!
        $hasConflict = $service->checkRoomConflict($room->id, $slot->id, $academicYear->id);
        $this->assertFalse($hasConflict);
    }

    public function test_manual_assign_rejects_conflicting_room_for_single_class_room(): void
    {
        $service = app(ScheduleGeneratorService::class);

        $room = Room::create([
            'room_code' => 'LAB-STRICT',
            'room_name' => 'Lab Komputer Ketat',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::first();
        $slot = TimeSlot::first();
        $classes = Classes::take(2)->get();

        if ($classes->count() < 2) {
            $this->markTestSkipped('Need at least 2 classes for this test');
        }

        $class1 = $classes[0];
        $class2 = $classes[1];

        // Class 1 is occupying the room at this slot
        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class1->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
            'is_locked' => false,
            'status' => 'draft',
            'created_by' => 1,
        ]);

        // Attempting to manually assign Class 2 into the same room at the same slot should throw an exception
        $this->expectException(Exception::class);
        $this->expectExceptionMessageMatches('/sudah digunakan oleh kelas lain/i');

        $service->manualAssign([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class2->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
            'custom_activity' => 'Praktikum Komputer',
            'is_locked' => true,
        ], 1);
    }

    public function test_publish_preserves_room_id(): void
    {
        $service = app(ScheduleGeneratorService::class);

        $room = Room::create([
            'room_code' => 'R-LAB-PUB',
            'room_name' => 'Lab Komputer Publish',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::first();
        $slot = TimeSlot::first();
        $class = Classes::first();

        // Clear existing schedules for this class in this year
        Schedule::where('academic_year_id', $academicYear->id)->where('class_id', $class->id)->delete();

        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
            'custom_activity' => 'Sesi Komputer',
            'is_locked' => true,
            'status' => 'draft',
            'created_by' => 1,
        ]);

        $result = $service->publish($academicYear->id, $class->id, true, 1);
        $this->assertGreaterThan(0, $result['published_count']);

        $this->assertDatabaseHas('published_schedules', [
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slot->id,
            'room_id' => $room->id,
        ]);
    }

    public function test_can_reset_schedules_via_api(): void
    {
        $user = User::factory()->create();
        $academicYear = AcademicYear::first();
        $class = Classes::first();
        $slots = TimeSlot::take(2)->get();

        // Jadwal draft biasa (unlocked)
        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slots[0]->id,
            'is_locked' => false,
            'status' => 'draft',
            'created_by' => 1,
        ]);

        // Jadwal draft yang dikunci (locked / kegiatan rutin)
        Schedule::create([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slots[1]->id,
            'is_locked' => true,
            'custom_activity' => 'Upacara Bendera',
            'status' => 'draft',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/wizard/reset', [
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        // Verifikasi bahwa seluruh jadwal termasuk yang terkunci ikut terhapus
        $remainingSchedulesCount = Schedule::where('academic_year_id', $academicYear->id)
            ->where('class_id', $class->id)
            ->count();

        $this->assertEquals(0, $remainingSchedulesCount, 'Reset harus menghapus jadwal yang terkunci juga');
    }
}
