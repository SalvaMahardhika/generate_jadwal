<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\PublishedSchedule;
use App\Models\SchedulePdfSetting;
use App\Models\TimeSlot;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SchedulePdfService
{
    /**
     * @var array<int, string>
     */
    private const DAYS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    public function __construct(
        protected ScheduleGeneratorService $generatorService
    ) {}

    /**
     * Menghasilkan instance DomPDF dan nama berkas untuk jadwal resmi.
     *
     * @param  array<string, mixed>  $params
     * @return array{pdf: DomPdfInstance, filename: string}
     */
    public function generatePdf(array $params): array
    {
        $setting = SchedulePdfSetting::current();
        $academicYear = AcademicYear::query()->findOrFail((int) $params['academic_year_id']);
        $semesterLabel = $academicYear->semester === 'odd' ? 'Semester Ganjil' : 'Semester Genap';
        $academicYearLabel = "{$academicYear->name} ({$semesterLabel})";
        $mode = (string) ($params['mode'] ?? 'master');

        $allTimeSlots = TimeSlot::query()
            ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('period_number', 'asc')
            ->get();

        $viewData = match ($mode) {
            'class' => $this->buildClassViewData((int) $params['class_id'], $academicYear, $academicYearLabel, $allTimeSlots, $setting),
            'teacher' => $this->buildTeacherViewData((int) $params['teacher_id'], $academicYear, $academicYearLabel, $allTimeSlots, $setting),
            'room' => $this->buildRoomViewData((int) $params['room_id'], $academicYear, $academicYearLabel, $allTimeSlots, $setting),
            default => $this->buildMasterViewData($academicYear, $academicYearLabel, $allTimeSlots, $setting),
        };

        $paperSize = $setting->paper_size === 'f4'
            ? [0, 0, 609.45, 935.43]
            : ($setting->paper_size ?: 'a4');
        $orientation = $setting->orientation ?: 'landscape';

        $pdf = Pdf::loadView('pdf.schedule-pdf', $viewData)
            ->setPaper($paperSize, $orientation);

        return [
            'pdf' => $pdf,
            'filename' => $viewData['filename'],
        ];
    }

    /**
     * Data untuk mode Semua Kelas (master).
     *
     * @return array<string, mixed>
     */
    private function buildMasterViewData(
        AcademicYear $academicYear,
        string $academicYearLabel,
        Collection $allTimeSlots,
        SchedulePdfSetting $setting
    ): array {
        $masterData = $this->generatorService->getMasterMatrixData($academicYear->id, null, 'published');
        $classes = $masterData['classes'];
        $matrix = $masterData['matrix'];

        $sections = [];
        foreach ($classes as $cls) {
            $classSchedules = $matrix[$cls->id] ?? collect();
            $sections[] = $this->buildClassSection($cls, $allTimeSlots, $classSchedules);
        }

        $safeYear = Str::slug($academicYear->name, '_');

        return [
            'mode' => 'master',
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'days' => self::DAYS,
            'sections' => $sections,
            'subtitle' => 'Semua Kelas',
            'printDate' => now()->translatedFormat('d F Y'),
            'filename' => "Jadwal_Resmi_{$safeYear}_Semua_Kelas.pdf",
        ];
    }

    /**
     * Data untuk mode Per Kelas.
     *
     * @return array<string, mixed>
     */
    private function buildClassViewData(
        int $classId,
        AcademicYear $academicYear,
        string $academicYearLabel,
        Collection $allTimeSlots,
        SchedulePdfSetting $setting
    ): array {
        $cls = Classes::with(['grade', 'major', 'timeSlotProfile'])->findOrFail($classId);

        $schedules = PublishedSchedule::with([
            'classSubjectTeacher.classSubject.subject',
            'classSubjectTeacher.teacher',
            'timeSlot',
            'room',
        ])
            ->where('academic_year_id', $academicYear->id)
            ->where('class_id', $cls->id)
            ->get()
            ->keyBy('time_slot_id');

        $sections = [$this->buildClassSection($cls, $allTimeSlots, $schedules)];
        $safeYear = Str::slug($academicYear->name, '_');
        $safeClass = Str::slug($cls->class_name, '_');

        return [
            'mode' => 'class',
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'days' => self::DAYS,
            'sections' => $sections,
            'subtitle' => "Kelas {$cls->class_name}",
            'printDate' => now()->translatedFormat('d F Y'),
            'filename' => "Jadwal_Resmi_{$safeYear}_Kelas_{$safeClass}.pdf",
        ];
    }

    /**
     * Data untuk mode Per Guru.
     *
     * @return array<string, mixed>
     */
    private function buildTeacherViewData(
        int $teacherId,
        AcademicYear $academicYear,
        string $academicYearLabel,
        Collection $allTimeSlots,
        SchedulePdfSetting $setting
    ): array {
        $teacherData = $this->generatorService->getTeacherMatrixData($teacherId, $academicYear->id, null, 'published');
        $teacher = $teacherData['teacher'];
        $schedules = $teacherData['schedules'];

        $grid = [];
        $breakGrid = [];
        $periodsSet = [];
        $timeLabels = [];
        $legendMap = [];

        foreach ($allTimeSlots as $slot) {
            $day = strtolower((string) $slot->day);
            $p = (int) $slot->period_number;
            $periodsSet[$p] = $p;
            if (! isset($timeLabels[$p])) {
                $timeLabels[$p] = substr((string) $slot->start_time, 0, 5).' - '.substr((string) $slot->end_time, 0, 5);
            }
            if ($slot->is_break) {
                $breakGrid[$day][$p] = true;
            }
        }

        foreach ($schedules as $sched) {
            if (! $sched->timeSlot) {
                continue;
            }
            $day = strtolower((string) $sched->timeSlot->day);
            $period = (int) $sched->timeSlot->period_number;
            $periodsSet[$period] = $period;
            $timeLabels[$period] = substr((string) $sched->timeSlot->start_time, 0, 5).' - '.substr((string) $sched->timeSlot->end_time, 0, 5);

            $subject = $sched->classSubjectTeacher?->classSubject?->subject;
            $colorHex = $this->normalizeHexColor($subject?->color_code, '#BFDBFE');
            $subjectName = $subject?->subject_name ?? ($sched->custom_activity ?: '-');
            $className = $sched->class?->class_name ?? '-';
            $roomName = $sched->room?->room_name;

            $grid[$day][$period][] = [
                'subject_name' => $subjectName,
                'class_name' => $className,
                'room_name' => $roomName,
                'color_hex' => $colorHex,
                'text_color' => $this->getContrastTextColor($colorHex),
                'is_routine' => ! empty($sched->custom_activity),
            ];

            if (! empty($subjectName) && $subjectName !== '-') {
                $key = $subjectName.'_'.$className;
                if (! isset($legendMap[$key])) {
                    $legendMap[$key] = [
                        'subject_name' => $subjectName,
                        'sub_label' => $className,
                        'color_hex' => $colorHex,
                        'jp' => 0,
                    ];
                }
                $legendMap[$key]['jp']++;
            }
        }

        ksort($periodsSet);
        $safeYear = Str::slug($academicYear->name, '_');
        $safeTeacher = Str::slug($teacher->name, '_');

        return [
            'mode' => 'teacher',
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'days' => self::DAYS,
            'teacher' => $teacher,
            'totalAssignedJp' => $teacherData['total_assigned_jp'],
            'periods' => array_values($periodsSet),
            'timeLabels' => $timeLabels,
            'breakGrid' => $breakGrid,
            'grid' => $grid,
            'legend' => array_values($legendMap),
            'subtitle' => "Guru Pengampu: {$teacher->name}",
            'printDate' => now()->translatedFormat('d F Y'),
            'filename' => "Jadwal_Resmi_{$safeYear}_Guru_{$safeTeacher}.pdf",
        ];
    }

    /**
     * Data untuk mode Per Ruangan.
     *
     * @return array<string, mixed>
     */
    private function buildRoomViewData(
        int $roomId,
        AcademicYear $academicYear,
        string $academicYearLabel,
        Collection $allTimeSlots,
        SchedulePdfSetting $setting
    ): array {
        $roomData = $this->generatorService->getRoomMatrixData($roomId, $academicYear->id, null, 'published');
        $room = $roomData['room'];
        $schedules = $roomData['schedules'];

        $grid = [];
        $breakGrid = [];
        $periodsSet = [];
        $timeLabels = [];
        $legendMap = [];

        foreach ($allTimeSlots as $slot) {
            $day = strtolower((string) $slot->day);
            $p = (int) $slot->period_number;
            $periodsSet[$p] = $p;
            if (! isset($timeLabels[$p])) {
                $timeLabels[$p] = substr((string) $slot->start_time, 0, 5).' - '.substr((string) $slot->end_time, 0, 5);
            }
            if ($slot->is_break) {
                $breakGrid[$day][$p] = true;
            }
        }

        foreach ($schedules as $sched) {
            if (! $sched->timeSlot) {
                continue;
            }
            $day = strtolower((string) $sched->timeSlot->day);
            $period = (int) $sched->timeSlot->period_number;
            $periodsSet[$period] = $period;
            $timeLabels[$period] = substr((string) $sched->timeSlot->start_time, 0, 5).' - '.substr((string) $sched->timeSlot->end_time, 0, 5);

            $isRoutine = ! empty($sched->custom_activity);
            $subject = $sched->classSubjectTeacher?->classSubject?->subject;
            $colorHex = $isRoutine
                ? $this->normalizeHexColor($setting->routine_bg_color, '#FEF08A')
                : $this->normalizeHexColor($subject?->color_code, '#BFDBFE');
            $subjectName = $isRoutine
                ? "[Rutin] {$sched->custom_activity}"
                : ($subject?->subject_name ?? '-');
            $teacherName = $sched->classSubjectTeacher?->teacher?->name ?? '-';
            $className = $sched->class?->class_name ?? '-';

            $grid[$day][$period][] = [
                'class_name' => $className,
                'subject_name' => $subjectName,
                'teacher_name' => $teacherName,
                'color_hex' => $colorHex,
                'text_color' => $this->getContrastTextColor($colorHex),
                'is_routine' => $isRoutine,
            ];

            if (! $isRoutine && $subjectName !== '-') {
                $key = $subjectName.'_'.$teacherName;
                if (! isset($legendMap[$key])) {
                    $legendMap[$key] = [
                        'subject_name' => $subjectName,
                        'sub_label' => $teacherName,
                        'color_hex' => $colorHex,
                        'jp' => 0,
                    ];
                }
                $legendMap[$key]['jp']++;
            }
        }

        ksort($periodsSet);
        $safeYear = Str::slug($academicYear->name, '_');
        $safeRoom = Str::slug($room->room_name, '_');

        return [
            'mode' => 'room',
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'days' => self::DAYS,
            'room' => $room,
            'totalAssignedJp' => $roomData['total_assigned_jp'],
            'periods' => array_values($periodsSet),
            'timeLabels' => $timeLabels,
            'breakGrid' => $breakGrid,
            'grid' => $grid,
            'legend' => array_values($legendMap),
            'subtitle' => "Ruangan: {$room->room_name} ({$room->room_code})",
            'printDate' => now()->translatedFormat('d F Y'),
            'filename' => "Jadwal_Resmi_{$safeYear}_Ruangan_{$safeRoom}.pdf",
        ];
    }

    /**
     * Membangun struktur matriks dan legenda untuk satu kelas.
     *
     * @return array<string, mixed>
     */
    private function buildClassSection(Classes $cls, Collection $allTimeSlots, Collection $schedulesBySlot): array
    {
        $clsSlots = $cls->time_slot_profile_id
            ? $allTimeSlots->where('time_slot_profile_id', $cls->time_slot_profile_id)
            : $allTimeSlots;

        $periodsSet = [];
        $timeLabels = [];
        $slotsByDayPeriod = [];

        foreach ($clsSlots as $slot) {
            $day = strtolower((string) $slot->day);
            $period = (int) $slot->period_number;
            $periodsSet[$period] = $period;
            if (! isset($timeLabels[$period])) {
                $timeLabels[$period] = substr((string) $slot->start_time, 0, 5).' - '.substr((string) $slot->end_time, 0, 5);
            }
            $slotsByDayPeriod[$day][$period] = $slot;
        }

        ksort($periodsSet);

        $legendMap = [];
        $cells = [];

        foreach ($periodsSet as $period) {
            foreach (self::DAYS as $day) {
                $slot = $slotsByDayPeriod[$day][$period] ?? null;
                if (! $slot) {
                    $cells[$day][$period] = ['type' => 'empty'];

                    continue;
                }

                if ($slot->is_break) {
                    $cells[$day][$period] = ['type' => 'break'];

                    continue;
                }

                $sched = $schedulesBySlot->get($slot->id);
                if (! $sched) {
                    $cells[$day][$period] = ['type' => 'empty'];

                    continue;
                }

                if (! empty($sched->custom_activity)) {
                    $cells[$day][$period] = [
                        'type' => 'routine',
                        'activity' => $sched->custom_activity,
                    ];

                    continue;
                }

                $cst = $sched->classSubjectTeacher;
                if ($cst) {
                    $subjectName = $cst->classSubject?->subject?->subject_name ?? '-';
                    $teacherName = $cst->teacher?->name ?? '-';
                    $roomName = $sched->room?->room_name;
                    $colorHex = $this->normalizeHexColor($cst->classSubject?->subject?->color_code, '#BFDBFE');

                    $cells[$day][$period] = [
                        'type' => 'subject',
                        'subject_name' => $subjectName,
                        'teacher_name' => $teacherName,
                        'room_name' => $roomName,
                        'color_hex' => $colorHex,
                        'text_color' => $this->getContrastTextColor($colorHex),
                    ];

                    $key = $subjectName.'_'.$teacherName;
                    if (! isset($legendMap[$key])) {
                        $legendMap[$key] = [
                            'subject_name' => $subjectName,
                            'sub_label' => $teacherName,
                            'color_hex' => $colorHex,
                            'jp' => 0,
                        ];
                    }
                    $legendMap[$key]['jp']++;
                } else {
                    $cells[$day][$period] = ['type' => 'empty'];
                }
            }
        }

        return [
            'class' => $cls,
            'periods' => array_values($periodsSet),
            'timeLabels' => $timeLabels,
            'cells' => $cells,
            'legend' => array_values($legendMap),
        ];
    }

    /**
     * Normalisasi kode warna HEX menjadi #RRGGBB.
     */
    private function normalizeHexColor(?string $hex, string $fallback = '#E2E8F0'): string
    {
        if (! $hex) {
            return $fallback;
        }

        $clean = strtoupper(ltrim(trim($hex), '#'));
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }

        if (strlen($clean) === 6 && ctype_xdigit($clean)) {
            return '#'.$clean;
        }

        return $fallback;
    }

    /**
     * Menentukan warna teks (hitam atau putih) berdasarkan tingkat kecerahan background (sesuai Excel exporter).
     */
    private function getContrastTextColor(?string $hex): string
    {
        $normalized = $this->normalizeHexColor($hex, '#FFFFFF');
        $clean = ltrim($normalized, '#');
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;

        return $brightness >= 128 ? '#000000' : '#FFFFFF';
    }
}
