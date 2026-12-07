<?php

namespace Database\Seeders;

use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\ClassSubjectTeacher;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ClassSubjectSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        ClassSubjectTeacher::truncate();
        ClassSubject::truncate();
        Schema::enableForeignKeyConstraints();

        $classes = Classes::with('grade')->get();
        $subjects = Subject::all()->keyBy('subject_code');
        $teachers = Teacher::all();
        $rooms = Room::all()->keyBy('room_code');

        // Guru Spesialis
        $pabpTeacher = $teachers->where('nip', '198609202012011008')->first() ?? $teachers->first(); // Ust. Nur Hidayat
        $pjokTeacher = $teachers->where('nip', '199104122016011007')->first() ?? $teachers->first(); // Bambang Wijaya
        $bingTeacher = $teachers->where('nip', '199406142020022009')->first() ?? $teachers->first(); // Rina Utami
        $bjawaTeacher = $teachers->where('nip', '199307222019022010')->first() ?? $teachers->first(); // Sri Wahyuni
        $aiTeacher = $teachers->where('nip', '199510102022011011')->first() ?? $teachers->first(); // Faris Hamid

        // Ruangan Khusus & Laboratorium
        $labKomp = $rooms->get('LAB-KOMP');
        $labIpa = $rooms->get('LAB-IPA');
        $ruangSeni = $rooms->get('R-SENI');
        $lapangan = $rooms->get('LAP-UTAMA');

        foreach ($classes as $class) {
            $sequence = $class->grade?->sequence ?? 1;
            $classRoom = $rooms->get('RK-0'.$sequence);
            $homeroomTeacherId = $class->homeroom_teacher_id ?? $teachers->first()->id;

            /**
             * Alokasi JP Penuh Kurikulum SD (Tanpa Mapel KOKURIKULER):
             * Profile 1 (Kelas 1 & 2): 42 JP per minggu (100% penuh tanpa jeda)
             * Profile 2 (Kelas 3 & 4): 48 JP per minggu (100% penuh tanpa jeda)
             * Profile 3 (Kelas 5 & 6): 54 JP per minggu (100% penuh tanpa jeda)
             *
             * Aturan Pedagogis:
             * Mapel berat dan fondasi kognitif (MTK, BINDO, IPAS) diset is_priority = true
             * agar CP-SAT solver memprioritaskan penempatannya pada jam pagi.
             */
            $subjectConfigs = match ($sequence) {
                1, 2 => [
                    ['code' => 'PABP',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $pabpTeacher->id],
                    ['code' => 'PPKN',        'jp' => 6,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BINDO',       'jp' => 10, 'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'MTK',         'jp' => 6,  'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'PJOK',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $lapangan?->id,     'teacher_id' => $pjokTeacher->id],
                    ['code' => 'SENI',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $ruangSeni?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BING',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bingTeacher->id],
                    ['code' => 'BJAWA',       'jp' => 2,  'max_day' => 2, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bjawaTeacher->id],
                    ['code' => 'AI_KODING',   'jp' => 2,  'max_day' => 2, 'priority' => false, 'room' => $labKomp?->id,      'teacher_id' => $aiTeacher->id],
                ],
                3, 4 => [
                    ['code' => 'PABP',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $pabpTeacher->id],
                    ['code' => 'PPKN',        'jp' => 6,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BINDO',       'jp' => 8,  'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'MTK',         'jp' => 6,  'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'IPAS',        'jp' => 8,  'max_day' => 4, 'priority' => true,  'room' => $labIpa?->id,        'teacher_id' => $homeroomTeacherId],
                    ['code' => 'PJOK',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $lapangan?->id,     'teacher_id' => $pjokTeacher->id],
                    ['code' => 'SENI',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $ruangSeni?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BING',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bingTeacher->id],
                    ['code' => 'BJAWA',       'jp' => 2,  'max_day' => 2, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bjawaTeacher->id],
                    ['code' => 'AI_KODING',   'jp' => 2,  'max_day' => 2, 'priority' => false, 'room' => $labKomp?->id,      'teacher_id' => $aiTeacher->id],
                ],
                5, 6 => [
                    ['code' => 'PABP',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $pabpTeacher->id],
                    ['code' => 'PPKN',        'jp' => 6,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BINDO',       'jp' => 8,  'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'MTK',         'jp' => 8,  'max_day' => 4, 'priority' => true,  'room' => $classRoom?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'IPAS',        'jp' => 8,  'max_day' => 4, 'priority' => true,  'room' => $labIpa?->id,        'teacher_id' => $homeroomTeacherId],
                    ['code' => 'PJOK',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $lapangan?->id,     'teacher_id' => $pjokTeacher->id],
                    ['code' => 'SENI',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $ruangSeni?->id,    'teacher_id' => $homeroomTeacherId],
                    ['code' => 'BING',        'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bingTeacher->id],
                    ['code' => 'BJAWA',       'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $classRoom?->id,    'teacher_id' => $bjawaTeacher->id],
                    ['code' => 'AI_KODING',   'jp' => 4,  'max_day' => 4, 'priority' => false, 'room' => $labKomp?->id,      'teacher_id' => $aiTeacher->id],
                ],
                default => []
            };

            foreach ($subjectConfigs as $cfg) {
                $code = $cfg['code'];
                $totalJp = $cfg['jp'];

                if ($totalJp <= 0 || ! isset($subjects[$code])) {
                    continue;
                }

                $subject = $subjects[$code];

                $classSubject = ClassSubject::create([
                    'class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'room_id' => $cfg['room'],
                    'is_priority' => $cfg['priority'],
                    'total_jp' => $totalJp,
                    'max_jp_per_day' => $cfg['max_day'],
                    'status' => 'active',
                ]);

                ClassSubjectTeacher::create([
                    'class_subject_id' => $classSubject->id,
                    'teacher_id' => $cfg['teacher_id'],
                    'jp' => $totalJp,
                ]);
            }
        }
    }
}
