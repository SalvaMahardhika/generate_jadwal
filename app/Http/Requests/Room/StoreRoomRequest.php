<?php

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_code' => ['required', 'string', 'max:20', 'unique:rooms,room_code'],
            'room_name' => ['required', 'string', 'max:255'],
            'room_type' => ['required', 'in:kelas,laboratorium,khusus,outdoor'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'location' => ['nullable', 'string', 'max:255'],
            'allow_multiclass' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'room_code.required' => 'Kode ruangan wajib diisi.',
            'room_code.unique' => 'Kode ruangan sudah terdaftar.',
            'room_name.required' => 'Nama ruangan wajib diisi.',
            'room_type.required' => 'Tipe ruangan wajib dipilih.',
            'room_type.in' => 'Tipe ruangan tidak valid.',
            'capacity.integer' => 'Kapasitas ruangan harus berupa angka.',
            'capacity.min' => 'Kapasitas ruangan minimal 1.',
            'status.in' => 'Status ruangan tidak valid.',
        ];
    }
}
