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
        Schema::create('kehadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('sesi_id')->constrained('sesi_absensi')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('classes')->restrictOnDelete();
            $table->timestamp('waktu');
            $table->enum('status', ['hadir', 'terlambat']);

            $table->unique(['siswa_id', 'sesi_id']);
            $table->index(['kelas_id', 'waktu']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kehadiran');
    }
};
