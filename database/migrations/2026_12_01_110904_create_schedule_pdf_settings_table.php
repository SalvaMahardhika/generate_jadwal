<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('schedule_pdf_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('show_header')->default(true);
            $table->string('institution_name')->nullable();
            $table->string('school_name')->default('SEKOLAH MENENGAH KEJURUAN NEGERI');
            $table->string('school_address')->nullable();
            $table->string('document_title')->default('JADWAL PELAJARAN SEKOLAH RESMI');
            $table->string('paper_size', 20)->default('a4');
            $table->string('orientation', 20)->default('landscape');
            $table->boolean('use_subject_colors')->default(true);
            $table->boolean('show_legend')->default(true);
            $table->boolean('show_room')->default(true);
            $table->boolean('show_teacher')->default(true);
            $table->string('header_bg_color', 20)->default('#1E293B');
            $table->string('header_text_color', 20)->default('#FFFFFF');
            $table->string('break_bg_color', 20)->default('#E2E8F0');
            $table->string('routine_bg_color', 20)->default('#FEF08A');
            $table->string('signature_city')->nullable();
            $table->boolean('show_print_date')->default(true);
            $table->boolean('left_signature_enabled')->default(false);
            $table->string('left_signature_title')->nullable();
            $table->string('left_signature_name')->nullable();
            $table->string('left_signature_nip')->nullable();
            $table->boolean('right_signature_enabled')->default(true);
            $table->string('right_signature_title')->nullable();
            $table->string('right_signature_name')->nullable();
            $table->string('right_signature_nip')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_pdf_settings');
    }
};
