<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalisasi skema ke 3NF:
     * - descriptor wajah dipindah dari kolom JSON students ke tabel student_face_samples
     * - kehadiran (QR) digabung ke attendances lewat kolom sesi_absensi_id
     * - membersihkan sisa kolom lama untuk database yang sudah migrasi sebelumnya
     */
    public function up(): void
    {
        Schema::create('student_face_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('urut');
            $table->json('descriptor');
            $table->timestamps();

            $table->index(['student_id', 'urut']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'sesi_absensi_id')) {
                $table->foreignId('sesi_absensi_id')
                    ->nullable()
                    ->after('recorded_by')
                    ->constrained('sesi_absensi')
                    ->nullOnDelete();
            }
        });

        Schema::dropIfExists('kehadiran');

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->index(['student_id', 'status']);
        });

        // Bersih-bersih untuk database yang sudah menjalankan migrasi versi lama
        if (Schema::hasColumn('teachers', 'name')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropColumn('name');
            });
        }

        if (Schema::hasColumn('students', 'face_descriptors')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('face_descriptors');
            });
        }

        if (Schema::hasColumn('students', 'face_enrolled_at')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('face_enrolled_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasColumn('attendances', 'sesi_absensi_id')) {
                $table->dropConstrainedForeignId('sesi_absensi_id');
            }
        });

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

        Schema::dropIfExists('student_face_samples');
    }
};
