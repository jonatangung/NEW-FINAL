<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoAttendanceSeeder extends Seeder
{
    /**
     * Data absensi demo 30 hari terakhir. Idempotent: aman dijalankan ulang.
     * Jalankan manual: php artisan db:seed --class=Database\\Seeders\\DemoAttendanceSeeder
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        [$startDay, $endDay] = array_map('intval', explode('-', Setting::get('hari_sekolah', '1-5')));

        $date = now()->subDays(30)->startOfDay();
        $last = now()->subDay()->startOfDay();

        while ($date->lte($last)) {
            if ($date->dayOfWeek >= $startDay && $date->dayOfWeek <= $endDay && ! Holiday::isHoliday($date)) {
                $this->seedDay($date->copy(), $admin?->id);
            }

            $date->addDay();
        }

        Setting::set('last_processed_date', $last->toDateString());
    }

    private function seedDay(Carbon $date, ?int $adminId): void
    {
        Student::active()->with('kelas')->get()->each(function (Student $student) use ($date, $adminId) {
            $roll = random_int(1, 100);

            [$status, $method, $note, $recordedBy] = match (true) {
                $roll <= 78 => ['hadir', 'barcode_face', null, null],
                $roll <= 90 => ['terlambat', 'barcode_face', null, null],
                $roll <= 94 => ['izin', 'manual', 'Izin kepentingan keluarga', $adminId],
                $roll <= 98 => ['sakit', 'manual', 'Sakit, surat dokter menyusul', $adminId],
                default => ['alpha', 'system', null, null],
            };

            $checkIn = null;

            if ($status === 'hadir') {
                $checkIn = $date->copy()->setTime(6, random_int(40, 59), random_int(0, 59));
            } elseif ($status === 'terlambat') {
                $checkIn = $date->copy()->setTime(7, random_int(16, 59), random_int(0, 59));
            }

            Attendance::updateOrCreate(
                ['student_id' => $student->id, 'date' => $date->toDateString()],
                [
                    'check_in_at' => $checkIn,
                    'check_out_at' => null,
                    'status' => $status,
                    'method' => $method,
                    'face_score' => $method === 'barcode_face' ? round(random_int(2500, 4800) / 10000, 4) : null,
                    'note' => $note,
                    'recorded_by' => $recordedBy,
                ],
            );
        });
    }
}
