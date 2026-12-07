<?php

namespace App\Http\Requests\RoutineActivity;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoutineActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'activity_name' => ['required', 'string', 'max:255'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['required', 'string', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'start_period' => ['required', 'integer', 'min:1', 'max:15'],
            'end_period' => ['required', 'integer', 'min:1', 'max:15', 'gte:start_period'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'target_type' => ['nullable', 'string', 'in:all,grade,classes'],
            'grade_id' => ['nullable', 'exists:grades,id'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
            'is_locked' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'activity_name.required' => 'Nama kegiatan wajib diisi.',
            'days.required' => 'Minimal pilih 1 hari pelaksanaan.',
            'start_period.required' => 'Jam mulai wajib diisi.',
            'end_period.gte' => 'Jam selesai tidak boleh lebih awal dari jam mulai.',
        ];
    }
}
