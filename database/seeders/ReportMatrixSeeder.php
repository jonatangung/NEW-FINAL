<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReportMatrixSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $month = $monthStart->format('Y-m');

        $kelas = Kelas::firstOrCreate(
            ['name' => 'X-UJI-MATRIKS'],
            ['grade' => 'X', 'academic_year' => $now->year.'/'.($now->year + 1)]
        );

        $students = [];
        for ($i = 1; $i <= 5; $i++) {
            $nis = 'UJI'.$monthStart->format('Ym').str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = User::updateOrCreate(
                ['username' => 'uji_matrix_'.$i.'_'.$monthStart->format('Ym')],
                [
                    'name' => 'Siswa Uji '.$i,
                    'role' => 'siswa',
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                ]
            );

            $students[$i] = Student::updateOrCreate(
                ['nis' => $nis],
                [
                    'user_id' => $user->id,
                    'name' => 'Siswa Uji '.$i,
                    'class_id' => $kelas->id,
                    'status' => Student::STATUS_AKTIF,
                    'tanggal_masuk' => $monthStart->copy(),
                ]
            );
        }

        // Hari efektif contoh: hari kerja pertama di bulan berjalan
        $d1 = $monthStart->copy();
        while ($d1->isWeekend()) {
            $d1->addDay();
        }
        $d2 = $d1->copy()->addDay();
        while ($d2->isWeekend()) {
            $d2->addDay();
        }
        $d3 = $d2->copy()->addDay();
        while ($d3->isWeekend()) {
            $d3->addDay();
        }

        Holiday::updateOrCreate(['date' => $d3->toDateString()], ['description' => 'Libur uji matriks']);

        Attendance::updateOrCreate(['student_id' => $students[1]->id, 'date' => $d1->toDateString()], [
            'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => $d1->copy()->setTime(6, 55), 'face_score' => 0.4000,
        ]);
        Attendance::updateOrCreate(['student_id' => $students[2]->id, 'date' => $d1->toDateString()], [
            'status' => 'terlambat', 'method' => 'qr_face', 'check_in_at' => $d1->copy()->setTime(7, 20), 'face_score' => 0.4200,
        ]);
        Attendance::updateOrCreate(['student_id' => $students[3]->id, 'date' => $d1->toDateString()], [
            'status' => 'izin', 'method' => 'manual', 'note' => 'Izin keluarga',
        ]);
        Attendance::updateOrCreate(['student_id' => $students[4]->id, 'date' => $d1->toDateString()], [
            'status' => 'sakit', 'method' => 'manual', 'note' => 'Sakit',
        ]);
        // students[5] alpha (tanpa record) pada hari efektif

        // Scan gagal/manual hadir: harus tampil A* dan tidak dihitung hadir
        Attendance::updateOrCreate(['student_id' => $students[1]->id, 'date' => $d2->toDateString()], [
            'status' => 'hadir', 'method' => 'manual', 'note' => 'Manual tanpa scan valid', 'check_in_at' => $d2->copy()->setTime(7, 0),
        ]);

        // Pastikan data uji muncul di laporan
        Setting::set('last_processed_date', $d2->toDateString());
        Setting::set('hari_sekolah', '1-5');

        $this->command?->info('ReportMatrixSeeder: bulan uji '.$month.', kelas X-UJI-MATRIKS, last_processed_date='.$d2->toDateString());
    }
}
