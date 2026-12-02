<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('student_face_samples', 'sample_code')) {
            Schema::table('student_face_samples', function (Blueprint $table) {
                $table->string('sample_code', 64)->nullable()->unique();
            });
        }

        DB::table('student_face_samples')
            ->whereNull('sample_code')
            ->orderBy('id')
            ->chunkById(100, function ($samples): void {
                foreach ($samples as $sample) {
                    DB::table('student_face_samples')
                        ->where('id', $sample->id)
                        ->update(['sample_code' => bin2hex(random_bytes(32))]);
                }
            });

        Schema::table('student_face_samples', function (Blueprint $table) {
            $table->string('sample_code', 64)->nullable(false)->change();
            $table->unique(['student_id', 'urut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_face_samples', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'urut']);
            $table->dropUnique(['sample_code']);
            $table->dropColumn('sample_code');
            $table->index(['student_id', 'urut']);
        });
    }
};
