<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\ClassSubjectController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\RoutineActivityController;
use App\Http\Controllers\Api\SchedulePdfSettingController;
use App\Http\Controllers\Api\ScheduleWizardController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\TimeSlotController;
use App\Http\Controllers\Api\TimeSlotProfileController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Otentikasi
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Dashboard
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'stats']);
    });

    // Manajemen Pengguna
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/{user}', [UserController::class, 'show']);
        Route::put('/{user}', [UserController::class, 'update']);
        Route::delete('/{user}', [UserController::class, 'destroy']);
    });

    // Tahun Ajaran
    Route::prefix('academic-years')->group(function () {
        Route::get('/', [AcademicYearController::class, 'index']);
        Route::post('/', [AcademicYearController::class, 'store']);
        Route::get('/{academicYear}', [AcademicYearController::class, 'show']);
        Route::put('/{academicYear}', [AcademicYearController::class, 'update']);
        Route::delete('/{academicYear}', [AcademicYearController::class, 'destroy']);
        Route::patch('/{academicYear}/set-active', [AcademicYearController::class, 'setActive']);
    });

    // Jenjang / Tingkat
    Route::prefix('grades')->group(function () {
        Route::get('/', [GradeController::class, 'index']);
        Route::post('/', [GradeController::class, 'store']);
        Route::get('/{grade}', [GradeController::class, 'show']);
        Route::put('/{grade}', [GradeController::class, 'update']);
        Route::delete('/{grade}', [GradeController::class, 'destroy']);
    });

    // Jurusan
    Route::prefix('majors')->group(function () {
        Route::get('/', [MajorController::class, 'index']);
        Route::post('/', [MajorController::class, 'store']);
        Route::get('/{major}', [MajorController::class, 'show']);
        Route::put('/{major}', [MajorController::class, 'update']);
        Route::delete('/{major}', [MajorController::class, 'destroy']);
    });

    // Data Guru
    Route::prefix('teachers')->group(function () {
        Route::get('/', [TeacherController::class, 'index']);
        Route::post('/', [TeacherController::class, 'store']);
        Route::post('/import', [TeacherController::class, 'import']); // Endpoint Impor Excel Guru
        Route::get('/{teacher}', [TeacherController::class, 'show']);
        Route::put('/{teacher}', [TeacherController::class, 'update']);
        Route::delete('/{teacher}', [TeacherController::class, 'destroy']);
    });

    // Mata Pelajaran
    Route::prefix('subjects')->group(function () {
        Route::get('/', [SubjectController::class, 'index']);
        Route::post('/', [SubjectController::class, 'store']);
        Route::post('/import', [SubjectController::class, 'import']); // Endpoint Impor Excel
        Route::get('/{subject}', [SubjectController::class, 'show']);
        Route::put('/{subject}', [SubjectController::class, 'update']);
        Route::delete('/{subject}', [SubjectController::class, 'destroy']);
    });

    // Master Profil Slot Waktu (Template Jam)
    Route::prefix('time-slot-profiles')->group(function () {
        Route::get('/', [TimeSlotProfileController::class, 'index']);
        Route::post('/', [TimeSlotProfileController::class, 'store']);
        Route::get('/{timeSlotProfile}', [TimeSlotProfileController::class, 'show']);
        Route::put('/{timeSlotProfile}', [TimeSlotProfileController::class, 'update']);
        Route::delete('/{timeSlotProfile}', [TimeSlotProfileController::class, 'destroy']);
        Route::post('/{timeSlotProfile}/assign-classes', [TimeSlotProfileController::class, 'assignToClasses']);
        Route::post('/{timeSlotProfile}/duplicate', [TimeSlotProfileController::class, 'duplicate']);
    });

    // Slot Waktu / Jam Pelajaran
    Route::prefix('time-slots')->group(function () {
        Route::get('/', [TimeSlotController::class, 'index']);
        Route::post('/', [TimeSlotController::class, 'store']);
        Route::post('/generate', [TimeSlotController::class, 'generate']); // Rute Auto-Generate
        Route::delete('/day/{day}', [TimeSlotController::class, 'clearByDay']); // Rute Hapus Bulk per Hari
        Route::get('/{timeSlot}', [TimeSlotController::class, 'show']);
        Route::put('/{timeSlot}', [TimeSlotController::class, 'update']);
        Route::delete('/{timeSlot}', [TimeSlotController::class, 'destroy']);
    });

    // Manajemen Kelas
    Route::prefix('classes')->group(function () {
        Route::get('/', [ClassController::class, 'index']);
        Route::post('/', [ClassController::class, 'store']);
        Route::get('/{class}', [ClassController::class, 'show']);
        Route::put('/{class}', [ClassController::class, 'update']);
        Route::delete('/{class}', [ClassController::class, 'destroy']);

        // Plotting Mapel per Kelas
        Route::prefix('{class}/subjects')->group(function () {
            Route::get('/', [ClassSubjectController::class, 'getByClass']);
            Route::post('/', [ClassSubjectController::class, 'store']);
        });
    });

    // Plotting Mapel & Guru
    Route::prefix('class-subjects')->group(function () {
        Route::put('/{classSubject}', [ClassSubjectController::class, 'update']);
        Route::delete('/{classSubject}', [ClassSubjectController::class, 'destroy']);
    });

    // Manajemen Ruangan (Kelas, Lab, Aula, dll)
    Route::prefix('rooms')->group(function () {
        Route::get('/', [RoomController::class, 'index']);
        Route::post('/', [RoomController::class, 'store']);
        Route::get('/{room}', [RoomController::class, 'show']);
        Route::put('/{room}', [RoomController::class, 'update']);
        Route::delete('/{room}', [RoomController::class, 'destroy']);
    });

    // Kegiatan Rutin & Statis (Upacara, Senam, Pramuka, Literasi, dll.)
    Route::post('routine-activities/sync', [RoutineActivityController::class, 'sync']);
    Route::apiResource('routine-activities', RoutineActivityController::class);

    // Wizard Auto-Generate & Editor Jadwal
    Route::prefix('wizard')->group(function () {
        // Matriks Views
        Route::get('/matrix/master', [ScheduleWizardController::class, 'getMasterMatrix']);
        Route::get('/matrix/teacher/{teacher}', [ScheduleWizardController::class, 'getTeacherMatrix']);
        Route::get('/matrix/room/{room}', [ScheduleWizardController::class, 'getRoomMatrix']);
        Route::get('/matrix/class/{class}', [ScheduleWizardController::class, 'getMatrix']);
        Route::get('/matrix/{class}', [ScheduleWizardController::class, 'getMatrix']); // Kompatibilitas rute lama

        Route::get('/balance/{class}', [ScheduleWizardController::class, 'getBalance']);

        // Aksi Generator & Editor
        Route::post('/generate', [ScheduleWizardController::class, 'generate']);
        Route::post('/lock-slot', [ScheduleWizardController::class, 'lockSlot']);
        Route::post('/manual-assign', [ScheduleWizardController::class, 'manualAssign']);
        Route::post('/clear-slot', [ScheduleWizardController::class, 'clearSlot']);
        Route::post('/reset', [ScheduleWizardController::class, 'reset']);
        Route::post('/publish', [ScheduleWizardController::class, 'publish']);
        Route::post('/delete-published', [ScheduleWizardController::class, 'deletePublished']);
        Route::get('/export-pdf', [ScheduleWizardController::class, 'exportPdf']);
    });

    // Konfigurasi Dokumen PDF Jadwal Resmi
    Route::prefix('schedule-pdf-settings')->group(function () {
        Route::get('/', [SchedulePdfSettingController::class, 'show']);
        Route::put('/', [SchedulePdfSettingController::class, 'update']);
        Route::post('/reset', [SchedulePdfSettingController::class, 'reset']);
    });

});
