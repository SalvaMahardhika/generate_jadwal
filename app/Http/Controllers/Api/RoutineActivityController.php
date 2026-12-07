<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoutineActivity\StoreRoutineActivityRequest;
use App\Http\Requests\RoutineActivity\UpdateRoutineActivityRequest;
use App\Models\RoutineActivity;
use App\Services\RoutineActivityService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoutineActivityController extends Controller
{
    public function __construct(
        protected RoutineActivityService $routineActivityService
    ) {}

    /**
     * Menampilkan daftar kegiatan rutin berdasarkan tahun ajaran.
     */
    public function index(Request $request): JsonResponse
    {
        $academicYearId = $request->query('academic_year_id');
        if (! $academicYearId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter academic_year_id wajib disertakan.',
            ], 422);
        }

        $activities = $this->routineActivityService->getByAcademicYear((int) $academicYearId);

        return response()->json([
            'status' => 'success',
            'data' => $activities,
        ]);
    }

    /**
     * Menyimpan kegiatan rutin baru dan menguncinya di jadwal draft.
     */
    public function store(StoreRoutineActivityRequest $request): JsonResponse
    {
        try {
            $userId = $request->user()?->id ?? 1;
            $activity = $this->routineActivityService->create($request->validated(), $userId);

            return response()->json([
                'status' => 'success',
                'message' => "Kegiatan rutin '{$activity->activity_name}' berhasil ditambahkan dan disinkronkan ke jadwal.",
                'data' => $activity,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambahkan kegiatan rutin: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Memperbarui kegiatan rutin yang sudah ada dan memperbarui slot jadwalnya.
     */
    public function update(UpdateRoutineActivityRequest $request, RoutineActivity $routineActivity): JsonResponse
    {
        try {
            $userId = $request->user()?->id ?? 1;
            $updated = $this->routineActivityService->update($routineActivity, $request->validated(), $userId);

            return response()->json([
                'status' => 'success',
                'message' => "Kegiatan rutin '{$updated->activity_name}' berhasil diperbarui.",
                'data' => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui kegiatan rutin: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menghapus kegiatan rutin dan menghapus slotnya dari tabel jadwal.
     */
    public function destroy(RoutineActivity $routineActivity): JsonResponse
    {
        try {
            $name = $routineActivity->activity_name;
            $this->routineActivityService->delete($routineActivity);

            return response()->json([
                'status' => 'success',
                'message' => "Kegiatan rutin '{$name}' berhasil dihapus dan slot jadwal telah dibersihkan.",
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghapus kegiatan rutin: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menyinkronkan seluruh kegiatan rutin aktif ke tabel jadwal sebagai slot terkunci.
     */
    public function sync(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        try {
            $academicYearId = (int) $request->input('academic_year_id');
            $classId = $request->input('class_id') ? (int) $request->input('class_id') : null;
            $userId = $request->user()?->id ?? 1;

            $count = $this->routineActivityService->syncAllToSchedules($academicYearId, $classId, $userId);

            return response()->json([
                'status' => 'success',
                'message' => "Berhasil menyinkronkan {$count} kegiatan rutin ke slot jadwal.",
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyinkronkan kegiatan rutin: '.$e->getMessage(),
            ], 500);
        }
    }
}
