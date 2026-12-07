<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\ClassSubjectTeacher;
use App\Models\Grade;
use App\Models\Major;
use App\Models\PublishedSchedule;
use App\Models\Room;
use App\Models\SchedulePdfSetting;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimeSlot;
use App\Models\TimeSlotProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SchedulePdfExportTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Menyiapkan data minimal untuk pengujian export PDF jadwal resmi.
     *
     * @return array{academicYear: AcademicYear, class: Classes, teacher: Teacher, room: Room}
     */
    private function seedPublishedScheduleFixture(): array
    {
        $academicYear = AcademicYear::first() ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'odd',
            'is_active' => true,
        ]);

        $grade = Grade::first() ?? Grade::create([
            'grade_name' => 'X',
        ]);

        $major = Major::first() ?? Major::create([
            'major_code' => 'RPL-TEST',
            'major_name' => 'Rekayasa Perangkat Lunak',
        ]);

        $profile = TimeSlotProfile::first() ?? TimeSlotProfile::create([
            'name' => 'Profil Reguler Test',
            'description' => 'Test profile',
        ]);

        $slot = TimeSlot::where('time_slot_profile_id', $profile->id)->first() ?? TimeSlot::create([
            'time_slot_profile_id' => $profile->id,
            'day' => 'senin',
            'period_number' => 1,
            'start_time' => '07:00:00',
            'end_time' => '07:45:00',
            'is_break' => false,
        ]);

        $class = Classes::where('academic_year_id', $academicYear->id)->first() ?? Classes::create([
            'academic_year_id' => $academicYear->id,
            'grade_id' => $grade->id,
            'major_id' => $major->id,
            'time_slot_profile_id' => $profile->id,
            'class_name' => 'X RPL TEST',
            'status' => 'active',
        ]);

        $teacher = Teacher::first() ?? Teacher::create([
            'nip' => '198901012015011001',
            'name' => 'Guru Uji PDF',
            'status' => 'active',
        ]);

        $subject = Subject::first() ?? Subject::create([
            'subject_code' => 'MP-PDF',
            'subject_name' => 'Pemrograman Web',
            'color_code' => '#3B82F6',
        ]);

        $room = Room::first() ?? Room::create([
            'room_code' => 'R-PDF-01',
            'room_name' => 'Lab Komputer PDF',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $classSubject = ClassSubject::firstOrCreate([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ], [
            'weekly_hours' => 2,
            'room_id' => $room->id,
        ]);

        $cst = ClassSubjectTeacher::firstOrCreate([
            'class_subject_id' => $classSubject->id,
            'teacher_id' => $teacher->id,
        ], [
            'jp' => 2,
        ]);

        $userId = User::first()?->id ?? User::factory()->create()->id;

        PublishedSchedule::updateOrCreate([
            'academic_year_id' => $academicYear->id,
            'class_id' => $class->id,
            'time_slot_id' => $slot->id,
        ], [
            'class_subject_teacher_id' => $cst->id,
            'room_id' => $room->id,
            'is_locked' => false,
            'created_by' => $userId,
        ]);

        return [
            'academicYear' => $academicYear,
            'class' => $class,
            'teacher' => $teacher,
            'room' => $room,
        ];
    }

    public function test_can_get_update_and_reset_pdf_settings(): void
    {
        $getRes = $this->getJson('/api/v1/schedule-pdf-settings');
        $getRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.orientation', 'landscape');

        $payload = array_merge(SchedulePdfSetting::defaults(), [
            'school_name' => 'SMKN 1 PENGUJIAN',
            'orientation' => 'landscape',
            'use_subject_colors' => true,
            'left_signature_enabled' => false,
            'right_signature_enabled' => true,
            'right_signature_title' => 'Kepala Sekolah',
            'right_signature_name' => 'Drs. Ahmad Test, M.Pd',
            'right_signature_nip' => '197001012000031001',
        ]);

        $updateRes = $this->putJson('/api/v1/schedule-pdf-settings', $payload);
        $updateRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.school_name', 'SMKN 1 PENGUJIAN')
            ->assertJsonPath('data.left_signature_enabled', false)
            ->assertJsonPath('data.right_signature_enabled', true);

        $resetRes = $this->postJson('/api/v1/schedule-pdf-settings/reset');
        $resetRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.school_name', SchedulePdfSetting::defaults()['school_name']);
    }

    public function test_export_pdf_validates_required_parameters(): void
    {
        $response = $this->getJson('/api/v1/wizard/export-pdf');
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['academic_year_id']);

        $academicYear = AcademicYear::first() ?? AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'odd',
            'is_active' => true,
        ]);

        $classMissingRes = $this->getJson("/api/v1/wizard/export-pdf?academic_year_id={$academicYear->id}&mode=class");
        $classMissingRes->assertStatus(422)
            ->assertJsonValidationErrors(['class_id']);

        $roomMissingRes = $this->getJson("/api/v1/wizard/export-pdf?academic_year_id={$academicYear->id}&mode=room");
        $roomMissingRes->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);
    }

    public function test_can_export_pdf_for_all_matrix_modes(): void
    {
        $fixture = $this->seedPublishedScheduleFixture();
        $ayId = $fixture['academicYear']->id;

        $modes = [
            "academic_year_id={$ayId}&mode=master",
            "academic_year_id={$ayId}&mode=class&class_id={$fixture['class']->id}",
            "academic_year_id={$ayId}&mode=teacher&teacher_id={$fixture['teacher']->id}",
            "academic_year_id={$ayId}&mode=room&room_id={$fixture['room']->id}",
        ];

        foreach ($modes as $query) {
            $response = $this->get("/api/v1/wizard/export-pdf?{$query}");
            $response->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_can_export_pdf_with_zero_signatures(): void
    {
        $fixture = $this->seedPublishedScheduleFixture();

        SchedulePdfSetting::current()->update([
            'left_signature_enabled' => false,
            'right_signature_enabled' => false,
            'use_subject_colors' => true,
        ]);

        $response = $this->get("/api/v1/wizard/export-pdf?academic_year_id={$fixture['academicYear']->id}&mode=class&class_id={$fixture['class']->id}");
        $response->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
