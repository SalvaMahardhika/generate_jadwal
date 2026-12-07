<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\UpdateSchedulePdfSettingRequest;
use App\Models\SchedulePdfSetting;
use Illuminate\Http\JsonResponse;

class SchedulePdfSettingController extends Controller
{
    /**
     * Mengambil konfigurasi layout dokumen PDF jadwal resmi.
     */
    public function show(): JsonResponse
    {
        $setting = SchedulePdfSetting::current();

        return response()->json([
            'status' => 'success',
            'data' => $setting,
        ]);
    }

    /**
     * Memperbarui konfigurasi layout dokumen PDF jadwal resmi.
     */
    public function update(UpdateSchedulePdfSettingRequest $request): JsonResponse
    {
        $setting = SchedulePdfSetting::current();
        $setting->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi dokumen PDF berhasil disimpan.',
            'data' => $setting->fresh(),
        ]);
    }

    /**
     * Mengembalikan konfigurasi PDF ke nilai bawaan.
     */
    public function reset(): JsonResponse
    {
        $setting = SchedulePdfSetting::current();
        $setting->update(SchedulePdfSetting::defaults());

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi dokumen PDF berhasil direset ke bawaan.',
            'data' => $setting->fresh(),
        ]);
    }
}
