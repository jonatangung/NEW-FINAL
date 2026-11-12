<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Menambah nilai 'barcode' pada kolom method, data lama tidak diubah
    public function up()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE attendances MODIFY method ENUM('barcode_face', 'barcode', 'manual', 'system') NOT NULL");
    }

    // Mengembalikan daftar enum seperti semula
    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE attendances SET method = 'barcode_face' WHERE method = 'barcode'");
        DB::statement("ALTER TABLE attendances MODIFY method ENUM('barcode_face', 'manual', 'system') NOT NULL");
    }
};
