<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * PENTING: password default di bawah wajib diganti setelah sistem live.
     */
    public function run(): void
    {
        $this->call(SettingsSeeder::class);
        $this->call(JabatanGuruSeeder::class);
        $this->call(DemoAttendanceSeeder::class);

        $staff = [
            // Password admin dibuat pendek untuk uji lokal, wajib diganti sebelum sistem live
            ['name' => 'Administrator', 'username' => 'admin', 'role' => 'admin', 'password' => '123'],
            ['name' => 'Kepala Sekolah', 'username' => 'kepsek', 'role' => 'kepsek'],
            ['name' => 'Petugas Absensi', 'username' => 'petugas', 'role' => 'petugas'],
        ];

        foreach ($staff as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                $data + ['password' => 'password123', 'is_active' => true],
            );
        }

        $wali = [
            ['username' => 'guru1', 'name' => 'Budi Santoso', 'nip' => '198501012010011001'],
            ['username' => 'guru2', 'name' => 'Siti Aminah', 'nip' => '198703152011012002'],
            ['username' => 'guru3', 'name' => 'Andi Wijaya', 'nip' => '199002202012011003'],
        ];

        $teachers = [];

        foreach ($wali as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                ['name' => $data['name'], 'role' => 'guru', 'password' => 'password123', 'is_active' => true],
            );

            $teachers[] = Teacher::updateOrCreate(
                ['nip' => $data['nip']],
                ['user_id' => $user->id, 'name' => $data['name']],
            );
        }

        $kelasDefs = [
            ['name' => 'VII-A', 'grade' => '7', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $teachers[0]->id],
            ['name' => 'VII-B', 'grade' => '7', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $teachers[1]->id],
            ['name' => 'VIII-A', 'grade' => '8', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $teachers[2]->id],
        ];

        $classes = [];

        foreach ($kelasDefs as $def) {
            $classes[] = Kelas::updateOrCreate(['name' => $def['name']], $def);
        }

        for ($i = 1; $i <= 30; $i++) {
            $nis = '2026'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $kelas = $classes[($i - 1) % 3];

            $student = Student::updateOrCreate(['nis' => $nis], [
                'name' => fake()->name(),
                'class_id' => $kelas->id,
                'barcode_value' => 'SISWA-'.$nis,
                'status' => $i <= 28 ? Student::STATUS_AKTIF : Student::STATUS_NONAKTIF,
            ]);

            // 6 siswa pertama memiliki akun login role siswa.
            if ($i <= 6 && $student->user_id === null) {
                $user = User::updateOrCreate(
                    ['username' => 'siswa'.$i],
                    ['name' => $student->name, 'role' => 'siswa', 'password' => 'password123', 'is_active' => true],
                );

                $student->update(['user_id' => $user->id]);
            }
        }

        $recent = now()->subDays(9);
        while ($recent->isWeekend()) {
            $recent->subDay();
        }

        $holidays = [
            ['date' => $recent->toDateString(), 'description' => 'Libur contoh (demo)'],
            ['date' => '2026-12-25', 'description' => 'Hari Raya Natal'],
            ['date' => '2027-01-01', 'description' => 'Tahun Baru Masehi'],
        ];

        foreach ($holidays as $holiday) {
            Holiday::updateOrCreate(['date' => $holiday['date']], $holiday);
        }
    }
}
