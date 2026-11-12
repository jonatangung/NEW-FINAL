<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFaceSample;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanStationTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flushCache();
        Setting::set('hari_sekolah', '0-6');
        Setting::set('batas_terlambat', '23:59');
        Setting::set('batas_scan', '23:59');

        $this->petugas = User::factory()->role('petugas')->create();
        $this->kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
    }

    private function createStudent(array $attributes = []): Student
    {
        $student = Student::create(array_merge([
            'nis' => '2026'.fake()->unique()->numerify('###'),
            'name' => 'Siswa Uji',
            'class_id' => $this->kelas->id,
            'status' => 'aktif',
        ], $attributes));

        StudentFaceSample::create([
            'student_id' => $student->id,
            'urut' => 0,
            'descriptor' => array_fill(0, 128, 0.0),
        ]);

        return $student;
    }

    public function test_nis_siswa_aktif_memicu_verifikasi_wajah(): void
    {
        $siswa = $this->createStudent();

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('perlu_wajah', true)
            ->assertJsonPath('nama', 'Siswa Uji');
    }

    public function test_nis_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => '9999999'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('pesan', 'NIS tidak ditemukan atau siswa tidak aktif.');
    }

    public function test_nis_siswa_nonaktif_ditolak(): void
    {
        $siswa = $this->createStudent(['status' => 'nonaktif']);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertJsonPath('ok', false);
    }

    public function test_nis_lalu_wajah_cocok_menyimpan_absensi(): void
    {
        $siswa = $this->createStudent();

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), ['descriptor' => array_fill(0, 128, 0.0)])
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('status', 'hadir');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswa->id,
            'method' => 'nis_face',
        ]);
    }

    public function test_absensi_kembar_lewat_scan_ditolak(): void
    {
        $siswa = $this->createStudent();
        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today()->toDateString(),
            'status' => 'hadir',
            'method' => 'nis_face',
        ]);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertJsonPath('ok', false)
            ->assertJsonPath('pesan', 'Siswa Uji sudah absen hari ini.');
    }
}
