<?php

namespace Database\Seeders;

use App\Models\JabatanGuru;
use Illuminate\Database\Seeder;

class JabatanGuruSeeder extends Seeder
{
    public function run(): void
    {
        $jabatan = [
            ['nama' => 'Wali Kelas', 'kode' => 'wali-kelas', 'level_akses' => JabatanGuru::LEVEL_KELAS_SENDIRI],
            ['nama' => 'Kepala Sekolah', 'kode' => 'kepala-sekolah', 'level_akses' => JabatanGuru::LEVEL_SEMUA_KELAS],
            ['nama' => 'Guru Pembelajar', 'kode' => 'guru-pembelajar', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Kesiswaan', 'kode' => 'guru-kesiswaan', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Keamanan', 'kode' => 'guru-keamanan', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru BK', 'kode' => 'guru-bk', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Keagamaan', 'kode' => 'guru-keagamaan', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru PJOK', 'kode' => 'guru-pjok', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Kurikulum', 'kode' => 'guru-kurikulum', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Sarana Prasarana', 'kode' => 'guru-sarana-prasarana', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Humas', 'kode' => 'guru-humas', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Perpustakaan', 'kode' => 'guru-perpustakaan', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Piket', 'kode' => 'guru-piket', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Ekstrakurikuler', 'kode' => 'guru-ekstrakurikuler', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
            ['nama' => 'Guru Laboratorium', 'kode' => 'guru-laboratorium', 'level_akses' => JabatanGuru::LEVEL_ABSENSI],
        ];

        foreach ($jabatan as $data) {
            JabatanGuru::firstOrCreate(['kode' => $data['kode']], $data + ['aktif' => true]);
        }
    }
}
