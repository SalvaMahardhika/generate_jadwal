<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Grade;
use App\Models\Major;
use App\Models\RoutineActivity;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Models\TimeSlotProfile;
use App\Models\User;
use App\Services\RoutineActivityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoutineActivityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected AcademicYear $academicYear;

    protected TimeSlotProfile $profile;

    protected Grade $grade;

    protected Major $major;

    protected Classes $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->academicYear = AcademicYear::create([
            'name' => 'AY Test '.uniqid(),
            'semester' => 'odd',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);

        $this->profile = TimeSlotProfile::create([
            'academic_year_id' => $this->academicYear->id,
            'name' => 'Profil Uji '.uniqid(),
            'is_default' => false,
        ]);

        $this->grade = Grade::first() ?? Grade::create(['grade_name' => 'X', 'sequence' => 10, 'status' => 'active']);
        $this->major = Major::first() ?? Major::create(['major_name' => 'RPL', 'major_code' => 'RPL', 'status' => 'active']);

        $this->class = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'X-RPL-TEST',
            'status' => 'active',
        ]);

        // Buat slot waktu Senin s/d Jumat, jam 1-6
        foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat'] as $day) {
            for ($p = 1; $p <= 6; $p++) {
                TimeSlot::create([
                    'time_slot_profile_id' => $this->profile->id,
                    'day' => $day,
                    'period_number' => $p,
                    'start_time' => sprintf('%02d:00:00', 7 + $p - 1),
                    'end_time' => sprintf('%02d:45:00', 7 + $p - 1),
                    'is_break' => false,
                ]);
            }
        }
    }

    public function test_can_create_routine_activity_and_syncs_to_schedules(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/v1/routine-activities', [
            'academic_year_id' => $this->academicYear->id,
            'activity_name' => 'Upacara Bendera',
            'days' => ['senin'],
            'start_period' => 1,
            'end_period' => 1,
            'target_type' => 'all',
            'is_locked' => true,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('routine_activities', [
            'academic_year_id' => $this->academicYear->id,
            'activity_name' => 'Upacara Bendera',
        ]);

        // Slot jam 1 Senin harus otomatis terisi dan terkunci di schedules
        $this->assertDatabaseHas('schedules', [
            'academic_year_id' => $this->academicYear->id,
            'class_id' => $this->class->id,
            'custom_activity' => 'Upacara Bendera',
            'is_locked' => 1,
        ]);
    }

    public function test_can_update_routine_activity_and_syncs_schedules(): void
    {
        $activity = RoutineActivity::create([
            'academic_year_id' => $this->academicYear->id,
            'activity_name' => 'Pramuka Lama',
            'days' => ['jumat'],
            'start_period' => 5,
            'end_period' => 6,
            'target_type' => 'all',
            'is_locked' => true,
        ]);

        // Sync awal
        app(RoutineActivityService::class)->syncToSchedules($activity);

        $this->assertDatabaseHas('schedules', [
            'academic_year_id' => $this->academicYear->id,
            'custom_activity' => 'Pramuka Lama',
        ]);

        // Update via API
        $response = $this->actingAs($this->user)->putJson("/api/v1/routine-activities/{$activity->id}", [
            'activity_name' => 'Pramuka Wajib',
            'days' => ['jumat'],
            'start_period' => 5,
            'end_period' => 6,
            'target_type' => 'all',
            'is_locked' => true,
        ]);

        $response->assertStatus(200);

        // Slot lama terhapus, slot baru terpasang
        $this->assertDatabaseMissing('schedules', [
            'academic_year_id' => $this->academicYear->id,
            'custom_activity' => 'Pramuka Lama',
        ]);
        $this->assertDatabaseHas('schedules', [
            'academic_year_id' => $this->academicYear->id,
            'custom_activity' => 'Pramuka Wajib',
        ]);
    }

    public function test_can_delete_routine_activity_and_clears_schedules(): void
    {
        $activity = RoutineActivity::create([
            'academic_year_id' => $this->academicYear->id,
            'activity_name' => 'Literasi Pagi',
            'days' => ['selasa', 'rabu', 'kamis'],
            'start_period' => 1,
            'end_period' => 1,
            'target_type' => 'all',
            'is_locked' => true,
        ]);

        app(RoutineActivityService::class)->syncToSchedules($activity);

        $this->assertEquals(
            3,
            Schedule::where('academic_year_id', $this->academicYear->id)->where('custom_activity', 'Literasi Pagi')->count()
        );

        $response = $this->actingAs($this->user)->deleteJson("/api/v1/routine-activities/{$activity->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('routine_activities', ['id' => $activity->id]);
        $this->assertEquals(
            0,
            Schedule::where('academic_year_id', $this->academicYear->id)->where('custom_activity', 'Literasi Pagi')->count()
        );
    }
}
