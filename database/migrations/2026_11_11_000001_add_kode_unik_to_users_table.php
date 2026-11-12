<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tambah kolom kode_unik di users untuk staf (bukan siswa), lalu isi data yang sudah ada
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kode_unik', 20)->nullable()->unique();
        });

        // Users selain role siswa diberi kode sesuai peran
        foreach (User::where('role', '!=', 'siswa')->whereNull('kode_unik')->get() as $user) {
            $user->kode_unik = User::kodeUnikBaru($user->role);
            $user->save();
        }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['kode_unik']);
            $table->dropColumn('kode_unik');
        });
    }
};
