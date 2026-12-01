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
            ->assertJsonPath('pesan', 'Siswa Uji sudah tercatat hadir hari ini.');

        $this->assertDatabaseCount('attendance_logs', 0);
    }

    public function test_siswa_belum_daftar_wajah_ditolak_dan_tidak_dicatat(): void
    {
        $siswa = Student::create([
            'nis' => '2026999',
            'name' => 'Belum Wajah',
            'class_id' => $this->kelas->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('pesan', 'Data wajah Belum Wajah belum terdaftar. Silakan daftar wajah terlebih dahulu.');

        $this->assertDatabaseMissing('attendances', ['student_id' => $siswa->id]);
        $this->assertDatabaseCount('attendance_logs', 0);
        $this->assertNull(session('scan_siswa'));
    }

    public function test_wajah_tidak_cocok_tidak_menyimpan_absensi(): void
    {
        $siswa = $this->createStudent();

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), ['descriptor' => array_fill(0, 128, 1.0)])
            ->assertOk()
            ->assertJsonPath('sukses', false);

        $this->assertDatabaseMissing('attendances', ['student_id' => $siswa->id]);
        $this->assertDatabaseCount('attendance_logs', 0);
    }

    public function test_panel_realtime_tidak_menghitung_alpha_dan_bisa_diperbarui_oleh_qr(): void
    {
        $siswaAlpha = $this->createStudent(['name' => 'Siswa Alpha']);
        $siswaHadir = $this->createStudent(['name' => 'Siswa Hadir']);

        Attendance::create([
            'student_id' => $siswaAlpha->id,
            'date' => today(),
            'status' => 'alpha',
            'method' => 'system',
        ]);

        $this->actingAs($this->petugas)
            ->getJson(route('scan.panel'))
            ->assertOk()
            ->assertJsonPath('sudah', 0)
            ->assertJsonPath('belum', 2)
            ->assertJsonPath('terakhir', null);

        Attendance::create([
            'student_id' => $siswaHadir->id,
            'date' => today(),
            'check_in_at' => now(),
            'status' => 'hadir',
            'method' => 'qr_face',
        ]);

        $this->actingAs($this->petugas)
            ->getJson(route('scan.panel'))
            ->assertOk()
            ->assertJsonPath('sudah', 1)
            ->assertJsonPath('belum', 1)
            ->assertJsonPath('terakhir.nama', 'Siswa Hadir');
    }

    public function test_siswa_berstatus_alpha_masih_bisa_scan_dan_mengganti_alpha(): void
    {
        $siswa = $this->createStudent(['name' => 'Siswa Susulan']);

        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today(),
            'status' => 'alpha',
            'method' => 'system',
        ]);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswa->nis])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('perlu_wajah', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), ['descriptor' => array_fill(0, 128, 0.0)])
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('panel.sudah', 1)
            ->assertJsonPath('panel.belum', 0);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswa->id,
            'status' => 'hadir',
            'method' => 'nis_face',
        ]);
    }
}
