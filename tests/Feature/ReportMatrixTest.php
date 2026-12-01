<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    private function makeClass(string $name = 'X-A'): Kelas
    {
        return Kelas::create([
            'name' => $name,
            'grade' => 'X',
            'academic_year' => '2026/2027',
        ]);
    }

    private function makeStudent(Kelas $kelas, string $nis, string $name): Student
    {
        $user = User::create([
            'name' => $name,
            'username' => strtolower(str_replace(' ', '', $name)).$nis,
            'password' => bcrypt('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'name' => $name,
            'class_id' => $kelas->id,
            'status' => Student::STATUS_AKTIF,
        ]);
    }

    public function test_februari_kabisat_dan_non_kabisat_menghasilkan_jumlah_hari_dinamis(): void
    {
        Setting::set('hari_sekolah', '0-6');
        Setting::set('last_processed_date', '2024-02-29');

        $service = new ReportService;
        $leap = $service->buildDays(Carbon::parse('2024-02-01'), Carbon::parse('2024-02-29'));
        $this->assertCount(29, $leap);
        $this->assertSame(29, count(array_filter($leap, fn ($d) => $d['is_effective'])));

        Setting::set('last_processed_date', '2023-02-28');
        $nonLeap = $service->buildDays(Carbon::parse('2023-02-01'), Carbon::parse('2023-02-28'));
        $this->assertCount(28, $nonLeap);
        $this->assertSame(28, count(array_filter($nonLeap, fn ($d) => $d['is_effective'])));
    }

    public function test_terlambat_dihitung_hadir_dalam_persentase(): void
    {
        Setting::set('hari_sekolah', '0-6');
        Setting::set('last_processed_date', '2026-03-02');

        $kelas = $this->makeClass();
        $s1 = $this->makeStudent($kelas, '1001', 'Tepat');
        $s2 = $this->makeStudent($kelas, '1002', 'Telat');

        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-01', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-01 06:50:00']);
        Attendance::create(['student_id' => $s2->id, 'date' => '2026-03-01', 'status' => 'terlambat', 'method' => 'qr_face', 'check_in_at' => '2026-03-01 07:20:00']);
        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-02', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-02 06:50:00']);
        Attendance::create(['student_id' => $s2->id, 'date' => '2026-03-02', 'status' => 'terlambat', 'method' => 'nis_face', 'check_in_at' => '2026-03-02 07:30:00']);

        $service = new ReportService;
        $matrix = $service->monthlyMatrix(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-02'), $kelas->id);

        $this->assertSame(2, $matrix['hari_efektif']);
        foreach ($matrix['rows'] as $row) {
            $this->assertEquals(100.0, $row['persen']);
            $this->assertSame(0, $row['alpha']);
        }
        $this->assertEquals(100.0, $matrix['totals']['persen']);
    }

    public function test_hari_libur_tidak_menjadi_alpha_dan_tidak_dihitung_hari_efektif(): void
    {
        Setting::set('hari_sekolah', '0-6');
        Setting::set('last_processed_date', '2026-03-03');
        Holiday::create(['date' => '2026-03-02', 'description' => 'Libur Uji']);

        $kelas = $this->makeClass();
        $s1 = $this->makeStudent($kelas, '2001', 'Siswa Libur');

        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-01', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-01 06:50:00']);
        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-03', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-03 06:50:00']);

        $service = new ReportService;
        $matrix = $service->monthlyMatrix(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-03'), $kelas->id);

        $this->assertSame(2, $matrix['hari_efektif']); // 3 hari minus 1 libur
        $row = $matrix['rows'][0];
        $this->assertSame('-', $row['cells']['2026-03-02']['label']);
        $this->assertSame(0, $row['alpha']);
        $this->assertEquals(100.0, $row['persen']);
    }

    public function test_scan_gagal_atau_manual_tidak_dihitung_hadir_dan_tampil_a_star(): void
    {
        Setting::set('hari_sekolah', '0-6');
        Setting::set('last_processed_date', '2026-03-01');

        $kelas = $this->makeClass();
        $s1 = $this->makeStudent($kelas, '3001', 'Scan Gagal');
        $s2 = $this->makeStudent($kelas, '3002', 'Scan Valid');

        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-01', 'status' => 'hadir', 'method' => 'manual', 'note' => 'Manual']);
        Attendance::create(['student_id' => $s2->id, 'date' => '2026-03-01', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-01 07:00:00']);

        $service = new ReportService;
        $matrix = $service->monthlyMatrix(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-01'), $kelas->id);

        $rowFail = collect($matrix['rows'])->firstWhere('nis', '3001');
        $rowOk = collect($matrix['rows'])->firstWhere('nis', '3002');

        $this->assertSame('A*', $rowFail['cells']['2026-03-01']['label']);
        $this->assertSame('M', $rowFail['cells']['2026-03-01']['code']);
        $this->assertSame(0, $rowFail['alpha']); // bukan alpha
        $this->assertSame(1, $rowFail['manual_invalid']);
        $this->assertEquals(0.0, $rowFail['persen']); // tidak dihitung hadir

        $this->assertSame('✓', $rowOk['cells']['2026-03-01']['label']);
        $this->assertEquals(100.0, $rowOk['persen']);
    }

    public function test_konsistensi_persentase_kartu_dan_tabel(): void
    {
        Setting::set('hari_sekolah', '0-6');
        Setting::set('last_processed_date', '2026-03-02');

        $kelas = $this->makeClass();
        $s1 = $this->makeStudent($kelas, '4001', 'Satu');
        $s2 = $this->makeStudent($kelas, '4002', 'Dua');

        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-01', 'status' => 'hadir', 'method' => 'nis_face', 'check_in_at' => '2026-03-01 06:50:00']);
        Attendance::create(['student_id' => $s1->id, 'date' => '2026-03-02', 'status' => 'terlambat', 'method' => 'qr_face', 'check_in_at' => '2026-03-02 07:20:00']);
        // s2 alpha kedua hari

        $service = new ReportService;
        $from = Carbon::parse('2026-03-01');
        $to = Carbon::parse('2026-03-02');
        $matrix = $service->monthlyMatrix($from, $to, $kelas->id);

        $persenKartu = $matrix['totals']['persen'];
        $persenService = $service->persenHadir($from, $to, $kelas->id);
        $classRecap = $service->classRecap($from, $to)->firstWhere('class_id', $kelas->id);

        $this->assertEquals($persenKartu, $persenService);
        $this->assertEquals($persenKartu, $classRecap->persen);

        $expected = round(((2 / 2) + (0 / 2)) / 2 * 100, 2); // rata-rata persen per siswa: s1 100%, s2 0%
        $this->assertEquals($expected, $persenKartu);
    }

    public function test_admin_laporan_menolak_filter_tidak_valid(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'adminlaporan',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/laporan?mode=rentang&dari=2026-03-10&sampai=2026-03-01')
            ->assertSessionHasErrors(['dari', 'sampai']);

        $this->actingAs($admin)
            ->get('/laporan?bulan=2026-13')
            ->assertSessionHasErrors(['bulan']);

        $this->actingAs($admin)
            ->get('/laporan?class_id=abc')
            ->assertSessionHasErrors(['class_id']);
    }

    public function test_admin_export_laporan_menolak_filter_tidak_valid(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'adminexport',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/laporan/export?mode=rentang&dari=2026-03-10')
            ->assertSessionHasErrors(['dari', 'sampai']);

        $this->actingAs($admin)
            ->get('/laporan/export-pdf?tab=aneh')
            ->assertSessionHasErrors(['tab']);
    }
}
