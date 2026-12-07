<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\ExportSchedulePdfRequest;
use App\Http\Requests\Schedule\GenerateScheduleRequest;
use App\Http\Requests\Schedule\LockSlotRequest;
use App\Http\Requests\Schedule\ManualAssignScheduleRequest;
use App\Models\Classes;
use App\Models\PublishedSchedule;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\TimeSlot;
use App\Services\ScheduleGeneratorService;
use App\Services\SchedulePdfService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScheduleWizardController extends Controller
{
    public function __construct(
        protected ScheduleGeneratorService $generatorService
    ) {}

    /**
     * 1. Class View: Matriks jadwal per kelas (menggunakan profil slot waktu kelas terkait).
     */
    public function getMatrix(Request $request, Classes $class): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id', $class->academic_year_id);
        $profileId = $request->query('time_slot_profile_id', $class->time_slot_profile_id);
        $source = $request->query('source', 'draft') === 'published' ? 'published' : 'draft';

        $timeSlots = TimeSlot::query()
            ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
            ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('period_number', 'asc')
            ->get();

        $modelClass = $source === 'published' ? PublishedSchedule::class : Schedule::class;

        $schedules = $modelClass::with([
            'classSubjectTeacher.classSubject.subject',
            'classSubjectTeacher.teacher',
            'timeSlot',
            'room',
        ])
            ->where('academic_year_id', $academicYearId)
            ->where('class_id', $class->id)
            ->get()
            ->each(function ($item) use ($source) {
                if ($source === 'published') {
                    $item->setAttribute('status', 'published');
                }
            })
            ->keyBy('time_slot_id');

        $balance = $this->generatorService->getClassBalance($class->id, (int) $academicYearId, $source);

        return response()->json([
            'status' => 'success',
            'data' => [
                'class' => $class->load([
                    'grade',
                    'major',
                    'academicYear',
                    'timeSlotProfile',
                    'classSubjects.subject',
                    'classSubjects.room',
                    'classSubjects.classSubjectTeachers.teacher',
                ]),
                'time_slots' => $timeSlots,
                'schedules' => $schedules,
                'balance' => $balance,
            ],
        ]);
    }

    /**
     * 2. Teacher View: Matriks jadwal per guru.
     */
    public function getTeacherMatrix(Request $request, Teacher $teacher): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id');
        if (! $academicYearId) {
            return response()->json(['status' => 'error', 'message' => 'Academic year ID wajib diisi.'], 422);
        }

        $profileId = $request->query('time_slot_profile_id');
        $source = $request->query('source', 'draft') === 'published' ? 'published' : 'draft';

        $timeSlots = TimeSlot::query()
            ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
            ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('period_number', 'asc')
            ->get();

        $data = $this->generatorService->getTeacherMatrixData(
            $teacher->id,
            (int) $academicYearId,
            $profileId ? (int) $profileId : null,
            $source
        );

        return response()->json([
            'status' => 'success',
            'data' => array_merge($data, ['time_slots' => $timeSlots]),
        ]);
    }

    /**
     * 3. Room View: Matriks jadwal per ruangan.
     */
    public function getRoomMatrix(Request $request, Room $room): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id');
        if (! $academicYearId) {
            return response()->json(['status' => 'error', 'message' => 'Academic year ID wajib diisi.'], 422);
        }

        $profileId = $request->query('time_slot_profile_id');
        $source = $request->query('source', 'draft') === 'published' ? 'published' : 'draft';

        $timeSlots = TimeSlot::query()
            ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
            ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('period_number', 'asc')
            ->get();

        $data = $this->generatorService->getRoomMatrixData(
            $room->id,
            (int) $academicYearId,
            $profileId ? (int) $profileId : null,
            $source
        );

        return response()->json([
            'status' => 'success',
            'data' => array_merge($data, ['time_slots' => $timeSlots]),
        ]);
    }

    /**
     * 3. Master View: Matriks jadwal makro seluruh kelas.
     */
    public function getMasterMatrix(Request $request): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id');
        if (! $academicYearId) {
            return response()->json(['status' => 'error', 'message' => 'Academic year ID wajib diisi.'], 422);
        }

        $profileId = $request->query('time_slot_profile_id');
        $source = $request->query('source', 'draft') === 'published' ? 'published' : 'draft';

        $timeSlots = TimeSlot::query()
            ->when($profileId, fn ($q) => $q->where('time_slot_profile_id', $profileId))
            ->orderByRaw("FIELD(day, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('period_number', 'asc')
            ->get();

        $data = $this->generatorService->getMasterMatrixData(
            (int) $academicYearId,
            $profileId ? (int) $profileId : null,
            $source
        );

        return response()->json([
            'status' => 'success',
            'data' => array_merge($data, ['time_slots' => $timeSlots]),
        ]);
    }

    /**
     * Mengambil status keseimbangan JP (balance) saja.
     */
    public function getBalance(Request $request, Classes $class): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id', $class->academic_year_id);
        $source = $request->query('source', 'draft') === 'published' ? 'published' : 'draft';

        $balance = $this->generatorService->getClassBalance($class->id, (int) $academicYearId, $source);

        return response()->json([
            'status' => 'success',
            'data' => $balance,
        ]);
    }

    /**
     * Auto-generate jadwal otomatis (Staging / Wizard).
     */
    public function generate(GenerateScheduleRequest $request): JsonResponse
    {
        set_time_limit(300);
        ini_set('max_execution_time', '300');

        try {
            $userId = $request->user()?->id ?? 1;
            $allowSaturday = $request->has('allow_saturday') ? $request->boolean('allow_saturday') : true;
            $result = $this->generatorService->generate(
                (int) $request->input('academic_year_id'),
                $request->input('class_id') ? (int) $request->input('class_id') : null,
                $userId,
                $request->input('max_period_number') ? (int) $request->input('max_period_number') : null,
                $request->input('driver'),
                $allowSaturday
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Proses auto-generate jadwal berhasil diselesaikan.',
                'data' => $result,
            ]);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 400 && $code <= 599) ? $code : 500;

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Mengunci atau membuka kuncian slot jadwal harian (Staging / Wizard).
     */
    public function lockSlot(LockSlotRequest $request): JsonResponse
    {
        try {
            $userId = $request->user()?->id ?? 1;
            $schedule = $this->generatorService->lockSlot($request->validated(), $userId);

            return response()->json([
                'status' => 'success',
                'message' => 'Status kuncian slot berhasil diperbarui.',
                'data' => $schedule,
            ]);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 400 && $code <= 599) ? $code : 500;

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Menempatkan/mengubah mapel secara manual dengan penanganan error bentrok (Staging / Wizard).
     */
    public function manualAssign(ManualAssignScheduleRequest $request): JsonResponse
    {
        try {
            $userId = $request->user()?->id ?? 1;
            $payload = $request->validated();

            if (isset($payload['apply_to_all_profiles']) && ! isset($payload['apply_to_all_classes'])) {
                $payload['apply_to_all_classes'] = $payload['apply_to_all_profiles'];
            }

            $schedule = $this->generatorService->manualAssign($payload, $userId);

            return response()->json([
                'status' => 'success',
                'message' => 'Jadwal berhasil diperbarui secara manual.',
                'data' => $schedule,
            ]);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 400 && $code <= 599) ? $code : 422;

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Mengosongkan 1 slot sel secara manual (Staging / Wizard).
     */
    public function clearSlot(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'time_slot_id' => ['required', 'exists:time_slots,id'],
            'clear_all_classes' => ['nullable', 'boolean'],
            'clear_all_profiles' => ['nullable', 'boolean'],
        ]);

        $clearAll = (bool) ($request->input('clear_all_profiles') ?? $request->input('clear_all_classes', false));

        $cleared = $this->generatorService->clearSlot(
            (int) $request->input('academic_year_id'),
            (int) $request->input('class_id'),
            (int) $request->input('time_slot_id'),
            $clearAll
        );

        return response()->json([
            'status' => 'success',
            'message' => $cleared ? 'Slot berhasil dikosongkan.' : 'Slot sudah kosong.',
        ]);
    }

    /**
     * Reset / Hapus slot jadwal (Staging / Wizard).
     * Secara default mereset seluruh jadwal termasuk slot yang terkunci.
     */
    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'keep_locked' => ['nullable', 'boolean'],
        ]);

        $keepLocked = $request->boolean('keep_locked', false);

        $affected = $this->generatorService->reset(
            (int) $request->input('academic_year_id'),
            $request->input('class_id') ? (int) $request->input('class_id') : null,
            $keepLocked
        );

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil mereset {$affected} entri jadwal.",
        ]);
    }

    /**
     * Menyalin jadwal dari Wizard (schedules) ke Jadwal Resmi (published_schedules).
     * Meminta konfirmasi jika jadwal resmi sudah ada dan force = false.
     */
    public function publish(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'force' => ['nullable', 'boolean'],
        ]);

        try {
            $userId = $request->user()?->id ?? 1;
            $result = $this->generatorService->publish(
                (int) $request->input('academic_year_id'),
                $request->input('class_id') ? (int) $request->input('class_id') : null,
                (bool) $request->input('force', false),
                $userId
            );

            if (! empty($result['requires_confirmation'])) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Jadwal resmi sudah ada. Konfirmasi diperlukan sebelum menimpa jadwal resmi.',
                    'data' => $result,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => "Berhasil mempublikasikan {$result['published_count']} entri jadwal ke Jadwal Resmi.",
                'data' => $result,
            ]);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 400 && $code <= 599) ? $code : 422;

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Menghapus seluruh jadwal resmi pada tahun ajaran terkait (published_schedules).
     * Draft di Wizard tetap utuh.
     */
    public function deletePublished(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
        ]);

        $affected = $this->generatorService->deletePublished(
            (int) $request->input('academic_year_id')
        );

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil menghapus seluruh ({$affected} entri) jadwal resmi.",
        ]);
    }

    /**
     * Mengekspor jadwal resmi (published_schedules) ke berkas PDF.
     */
    public function exportPdf(ExportSchedulePdfRequest $request, SchedulePdfService $pdfService): Response
    {
        $result = $pdfService->generatePdf($request->validated());

        return $result['pdf']->download($result['filename']);
    }
}
