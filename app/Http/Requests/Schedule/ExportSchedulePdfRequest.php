<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class ExportSchedulePdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'mode' => ['nullable', 'string', 'in:master,class,teacher,room'],
            'class_id' => ['required_if:mode,class', 'nullable', 'integer', 'exists:classes,id'],
            'teacher_id' => ['required_if:mode,teacher', 'nullable', 'integer', 'exists:teachers,id'],
            'room_id' => ['required_if:mode,room', 'nullable', 'integer', 'exists:rooms,id'],
        ];
    }
}
