<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchedulePdfSetting extends Model
{
    protected $fillable = [
        'show_header',
        'institution_name',
        'school_name',
        'school_address',
        'document_title',
        'paper_size',
        'orientation',
        'use_subject_colors',
        'show_legend',
        'show_room',
        'show_teacher',
        'header_bg_color',
        'header_text_color',
        'break_bg_color',
        'routine_bg_color',
        'signature_city',
        'show_print_date',
        'left_signature_enabled',
        'left_signature_title',
        'left_signature_name',
        'left_signature_nip',
        'right_signature_enabled',
        'right_signature_title',
        'right_signature_name',
        'right_signature_nip',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_header' => 'boolean',
            'use_subject_colors' => 'boolean',
            'show_legend' => 'boolean',
            'show_room' => 'boolean',
            'show_teacher' => 'boolean',
            'show_print_date' => 'boolean',
            'left_signature_enabled' => 'boolean',
            'right_signature_enabled' => 'boolean',
        ];
    }

    /**
     * Nilai default konfigurasi PDF jadwal resmi.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'show_header' => true,
            'institution_name' => 'PEMERINTAH PROVINSI / DINAS PENDIDIKAN',
            'school_name' => 'SEKOLAH MENENGAH KEJURUAN NEGERI',
            'school_address' => 'Jl. Pendidikan No. 1',
            'document_title' => 'JADWAL PELAJARAN SEKOLAH RESMI',
            'paper_size' => 'a4',
            'orientation' => 'landscape',
            'use_subject_colors' => true,
            'show_legend' => true,
            'show_room' => true,
            'show_teacher' => true,
            'header_bg_color' => '#1E293B',
            'header_text_color' => '#FFFFFF',
            'break_bg_color' => '#E2E8F0',
            'routine_bg_color' => '#FEF08A',
            'signature_city' => '',
            'show_print_date' => true,
            'left_signature_enabled' => false,
            'left_signature_title' => 'Mengetahui, Waka Kurikulum',
            'left_signature_name' => '........................................',
            'left_signature_nip' => '',
            'right_signature_enabled' => true,
            'right_signature_title' => 'Menyetujui, Kepala Sekolah',
            'right_signature_name' => '........................................',
            'right_signature_nip' => '',
        ];
    }

    /**
     * Mengambil konfigurasi aktif atau membuat record default pertama kali.
     */
    public static function current(): self
    {
        $setting = self::query()->first();

        if (! $setting) {
            $setting = self::query()->create(self::defaults());
        }

        return $setting;
    }
}
