<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\ClassSubjectTeacher;
use App\Models\Grade;
use App\Models\Major;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimeSlot;
use App\Models\TimeSlotProfile;
use App\Services\ScheduleGeneratorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ScheduleCpSatTest extends TestCase
{
    use DatabaseTransactions;

    protected AcademicYear $academicYear;

    protected TimeSlotProfile $profile;

    protected Grade $grade;

    protected Major $major;

    protected ScheduleGeneratorService $generator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->academicYear = AcademicYear::create([
            'name' => 'AY '.uniqid(),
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

        // Buat slot waktu Senin s/d Selasa, jam 1-4
        $days = ['senin', 'selasa'];
        foreach ($days as $day) {
            for ($p = 1; $p <= 4; $p++) {
                $startH = 7 + $p - 1;
                TimeSlot::create([
                    'time_slot_profile_id' => $this->profile->id,
                    'day' => $day,
                    'period_number' => $p,
                    'start_time' => sprintf('%02d:00:00', $startH),
                    'end_time' => sprintf('%02d:45:00', $startH),
                    'is_break' => false,
                ]);
            }
        }

        $this->generator = app(ScheduleGeneratorService::class);
    }

    public function test_cpsat_generates_schedules_optimally(): void
    {
        $class = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'X-RPL-CPSAT-1',
            'status' => 'active',
        ]);

        $teacher = Teacher::create([
            'name' => 'Guru CP-SAT A '.uniqid(),
            'teacher_code' => 'G-CPSAT-'.rand(100, 999),
            'status' => 'active',
        ]);

        $subject = Subject::create([
            'subject_name' => 'Pemrograman CP-SAT',
            'subject_code' => 'P-CP-'.rand(100, 999),
            'status' => 'active',
        ]);

        $classSubject = ClassSubject::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'total_jp' => 4,
            'max_jp_per_day' => 2,
            'is_priority' => true,
            'status' => 'active',
        ]);

        ClassSubjectTeacher::create([
            'class_subject_id' => $classSubject->id,
            'teacher_id' => $teacher->id,
            'jp' => 4,
        ]);

        $result = $this->generator->generate($this->academicYear->id, $class->id, 1, null, 'cpsat');

        $this->assertEquals(4, $result['placed_count']);
        $this->assertEquals(0, $result['unplaced_count']);
        $this->assertEquals(
            4,
            Schedule::where('academic_year_id', $this->academicYear->id)->where('class_id', $class->id)->count()
        );
    }

    public function test_cpsat_avoids_teacher_conflict_between_classes(): void
    {
        $teacher = Teacher::create([
            'name' => 'Guru Bersama CP-SAT '.uniqid(),
            'teacher_code' => 'G-SH-'.rand(100, 999),
            'status' => 'active',
        ]);

        $class1 = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'Kelas CP-1',
            'status' => 'active',
        ]);

        $class2 = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'Kelas CP-2',
            'status' => 'active',
        ]);

        $sub1 = Subject::create(['subject_name' => 'Mapel 1 '.uniqid(), 'subject_code' => 'M1-'.rand(100, 999), 'status' => 'active']);
        $sub2 = Subject::create(['subject_name' => 'Mapel 2 '.uniqid(), 'subject_code' => 'M2-'.rand(100, 999), 'status' => 'active']);

        $cs1 = ClassSubject::create(['class_id' => $class1->id, 'subject_id' => $sub1->id, 'total_jp' => 4, 'max_jp_per_day' => 2, 'status' => 'active']);
        ClassSubjectTeacher::create(['class_subject_id' => $cs1->id, 'teacher_id' => $teacher->id, 'jp' => 4]);

        $cs2 = ClassSubject::create(['class_id' => $class2->id, 'subject_id' => $sub2->id, 'total_jp' => 4, 'max_jp_per_day' => 2, 'status' => 'active']);
        ClassSubjectTeacher::create(['class_subject_id' => $cs2->id, 'teacher_id' => $teacher->id, 'jp' => 4]);

        $result = $this->generator->generate($this->academicYear->id, null, 1, null, 'cpsat');

        $this->assertEquals(8, $result['placed_count']);
        $this->assertEquals(0, $result['unplaced_count']);

        // Verifikasi tidak ada guru mengajar di 2 kelas pada time_slot_id yang sama
        $schedules = Schedule::where('academic_year_id', $this->academicYear->id)->get();
        $groupedBySlot = $schedules->groupBy('time_slot_id');

        foreach ($groupedBySlot as $slotId => $schedsInSlot) {
            $this->assertLessThanOrEqual(
                1,
                $schedsInSlot->count(),
                "Bentrok ditemukan pada time_slot_id: {$slotId}"
            );
        }
    }

    public function test_cpsat_avoids_exclusive_room_conflict(): void
    {
        $room = Room::create([
            'room_code' => 'LAB-'.rand(100, 999),
            'room_name' => 'Laboratorium CP-SAT',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $class1 = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'Kelas Lab-1',
            'status' => 'active',
        ]);

        $class2 = Classes::create([
            'academic_year_id' => $this->academicYear->id,
            'time_slot_profile_id' => $this->profile->id,
            'grade_id' => $this->grade->id,
            'major_id' => $this->major->id,
            'class_name' => 'Kelas Lab-2',
            'status' => 'active',
        ]);

        $t1 = Teacher::create(['name' => 'Guru Lab 1 '.uniqid(), 'teacher_code' => 'GL1-'.rand(100, 999), 'status' => 'active']);
        $t2 = Teacher::create(['name' => 'Guru Lab 2 '.uniqid(), 'teacher_code' => 'GL2-'.rand(100, 999), 'status' => 'active']);

        $sub = Subject::create(['subject_name' => 'Praktikum Komputer '.uniqid(), 'subject_code' => 'PK-'.rand(100, 999), 'status' => 'active']);

        $cs1 = ClassSubject::create([
            'class_id' => $class1->id,
            'subject_id' => $sub->id,
            'room_id' => $room->id,
            'total_jp' => 4,
            'max_jp_per_day' => 2,
            'status' => 'active',
        ]);
        ClassSubjectTeacher::create(['class_subject_id' => $cs1->id, 'teacher_id' => $t1->id, 'jp' => 4]);

        $cs2 = ClassSubject::create([
            'class_id' => $class2->id,
            'subject_id' => $sub->id,
            'room_id' => $room->id,
            'total_jp' => 4,
            'max_jp_per_day' => 2,
            'status' => 'active',
        ]);
        ClassSubjectTeacher::create(['class_subject_id' => $cs2->id, 'teacher_id' => $t2->id, 'jp' => 4]);

        $result = $this->generator->generate($this->academicYear->id, null, 1, null, 'cpsat');

        $this->assertEquals(8, $result['placed_count']);
        $this->assertEquals(0, $result['unplaced_count']);

        // Verifikasi tidak ada slot yang memakai ruangan eksklusif lebih dari 1 kelas
        $schedules = Schedule::where('academic_year_id', $this->academicYear->id)->where('room_id', $room->id)->get();
        $groupedBySlot = $schedules->groupBy('time_slot_id');

        foreach ($groupedBySlot as $slotId => $schedsInSlot) {
            $this->assertLessThanOrEqual(
                1,
                $schedsInSlot->count(),
                "Bentrok ruangan eksklusif pada slot {$slotId}"
            );
        }
    }
}
