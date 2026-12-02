<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_face_samples', function (Blueprint $table) {
            $table->longText('descriptor')->change();
        });

        DB::table('student_face_samples')
            ->orderBy('id')
            ->chunkById(100, function ($samples): void {
                foreach ($samples as $sample) {
                    $descriptor = json_decode($sample->descriptor, true, 512, JSON_THROW_ON_ERROR);
                    $encodedDescriptor = json_encode($descriptor, JSON_THROW_ON_ERROR);

                    DB::table('student_face_samples')
                        ->where('id', $sample->id)
                        ->update(['descriptor' => Crypt::encryptString($encodedDescriptor)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('student_face_samples')
            ->orderBy('id')
            ->chunkById(100, function ($samples): void {
                foreach ($samples as $sample) {
                    DB::table('student_face_samples')
                        ->where('id', $sample->id)
                        ->update(['descriptor' => Crypt::decryptString($sample->descriptor)]);
                }
            });

        Schema::table('student_face_samples', function (Blueprint $table) {
            $table->json('descriptor')->change();
        });
    }
};
