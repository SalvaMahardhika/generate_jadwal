<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchedulePdfSettingRequest extends FormRequest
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
            'show_header' => ['required', 'boolean'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'school_name' => ['required', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'document_title' => ['required', 'string', 'max:255'],
            'paper_size' => ['required', 'string', 'in:a4,f4,letter,legal'],
            'orientation' => ['required', 'string', 'in:landscape,portrait'],
            'use_subject_colors' => ['required', 'boolean'],
            'show_legend' => ['required', 'boolean'],
            'show_room' => ['required', 'boolean'],
            'show_teacher' => ['required', 'boolean'],
            'header_bg_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'header_text_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'break_bg_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'routine_bg_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'signature_city' => ['nullable', 'string', 'max:120'],
            'show_print_date' => ['required', 'boolean'],
            'left_signature_enabled' => ['required', 'boolean'],
            'left_signature_title' => ['nullable', 'string', 'max:255'],
            'left_signature_name' => ['nullable', 'string', 'max:255'],
            'left_signature_nip' => ['nullable', 'string', 'max:100'],
            'right_signature_enabled' => ['required', 'boolean'],
            'right_signature_title' => ['nullable', 'string', 'max:255'],
            'right_signature_name' => ['nullable', 'string', 'max:255'],
            'right_signature_nip' => ['nullable', 'string', 'max:100'],
        ];
    }
}
