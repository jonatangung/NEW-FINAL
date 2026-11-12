<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Enum diperluas dulu supaya nilai baru diterima, baru data lama dikonversi
        DB::statement("ALTER TABLE attendances MODIFY method ENUM('nis_face', 'qr_face', 'barcode_face', 'barcode', 'manual', 'system') NOT NULL");
        DB::statement("UPDATE attendances SET method = 'qr_face' WHERE method = 'barcode'");
        DB::statement("UPDATE attendances SET method = 'nis_face' WHERE method = 'barcode_face'");
        DB::statement("ALTER TABLE attendances MODIFY method ENUM('nis_face', 'qr_face', 'manual', 'system') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE attendances MODIFY method ENUM('nis_face', 'qr_face', 'barcode_face', 'barcode', 'manual', 'system') NOT NULL");
        DB::statement("UPDATE attendances SET method = 'barcode_face' WHERE method = 'nis_face'");
        DB::statement("UPDATE attendances SET method = 'barcode' WHERE method = 'qr_face'");
        DB::statement("ALTER TABLE attendances MODIFY method ENUM('barcode_face', 'barcode', 'manual', 'system') NOT NULL");
    }
};
