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
        $this->travelTo('2026-11-30 06:55:00');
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

        foreach (range(0, 2) as $urut) {
            StudentFaceSample::create([
                'student_id' => $student->id,
                'urut' => $urut,
                'descriptor' => array_fill(0, 128, 0.0),
            ]);
        }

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

    public function test_scan_station_renders_camera_preview_and_retry_control(): void
    {
        $this->actingAs($this->petugas)
            ->get(route('scan.station'))
            ->assertOk()
            ->assertSee('id="video"', false)
            ->assertSee('id="tombolKamera"', false)
            ->assertSee('role="status"', false);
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
            ->postJson(route('scan.wajah'), ['descriptors' => array_fill(0, 3, array_fill(0, 128, 0.0))])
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
            ->postJson(route('scan.wajah'), ['descriptors' => array_fill(0, 3, array_fill(0, 128, 1.0))])
            ->assertOk()
            ->assertJsonPath('sukses', false);

        $this->assertDatabaseMissing('attendances', ['student_id' => $siswa->id]);
        $this->assertDatabaseHas('attendance_logs', [
            'student_id' => $siswa->id,
            'result' => 'face_mismatch',
        ]);
    }

    public function test_ambiguous_face_within_threshold_is_rejected_even_when_target_is_closer(): void
    {
        $siswaTarget = $this->createStudent(['name' => 'Siswa Target']);
        $siswaLain = $this->createStudent(['name' => 'Siswa Lain']);
        $siswaLain->faceSamples()->delete();

        Setting::set('face_threshold', '0.55');
        $descriptorSiswaLain = array_fill(0, 128, 0.0);
        $descriptorSiswaLain[0] = 0.5;
        foreach (range(0, 2) as $urut) {
            StudentFaceSample::create([
                'student_id' => $siswaLain->id,
                'urut' => $urut,
                'descriptor' => $descriptorSiswaLain,
            ]);
        }

        $descriptorDipindai = array_fill(0, 128, 0.0);
        $descriptorDipindai[0] = 0.1;

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswaTarget->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), [
                'descriptors' => array_fill(0, 3, $descriptorDipindai),
            ])
            ->assertOk()
            ->assertJsonPath('sukses', false)
            ->assertJsonPath('pesan', 'Wajah cocok dengan lebih dari satu profil siswa. Pastikan NIS dan wajah yang dipindai berasal dari siswa yang sama.');

        $this->assertDatabaseMissing('attendances', ['student_id' => $siswaTarget->id]);
        $this->assertDatabaseHas('attendance_logs', [
            'student_id' => $siswaTarget->id,
            'result' => 'face_mismatch',
        ]);
    }

    public function test_target_face_is_accepted_when_other_students_are_outside_threshold(): void
    {
        $siswaTarget = $this->createStudent(['name' => 'Siswa Target']);
        $siswaLain = $this->createStudent(['name' => 'Siswa Lain']);
        $siswaLain->faceSamples()->delete();

        $descriptorSiswaLain = array_fill(0, 128, 1.0);
        foreach (range(0, 2) as $urut) {
            StudentFaceSample::create([
                'student_id' => $siswaLain->id,
                'urut' => $urut,
                'descriptor' => $descriptorSiswaLain,
            ]);
        }

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $siswaTarget->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), [
                'descriptors' => array_fill(0, 3, array_fill(0, 128, 0.0)),
            ])
            ->assertOk()
            ->assertJsonPath('sukses', true);

        $this->assertDatabaseHas('attendances', ['student_id' => $siswaTarget->id]);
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
            ->postJson(route('scan.wajah'), ['descriptors' => array_fill(0, 3, array_fill(0, 128, 0.0))])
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

    public function test_two_face_samples_are_not_enough_to_start_verification(): void
    {
        $student = Student::create([
            'nis' => 'NIS-2-SAMPLES',
            'name' => 'Dua Sampel',
            'class_id' => $this->kelas->id,
            'status' => 'aktif',
        ]);

        foreach ([0, 1] as $urut) {
            StudentFaceSample::create([
                'student_id' => $student->id,
                'urut' => $urut,
                'descriptor' => array_fill(0, 128, 0.0),
            ]);
        }

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('pesan', 'Data wajah Dua Sampel belum terdaftar. Silakan daftar wajah terlebih dahulu.');
    }

    public function test_distance_equal_to_threshold_is_accepted(): void
    {
        $student = $this->createStudent();
        Setting::set('face_threshold', '0.55');
        $descriptor = array_fill(0, 128, 0.0);
        $descriptor[0] = 0.55;

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), ['descriptors' => array_fill(0, 3, $descriptor)])
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('jarak', 0.55);
    }

    public function test_failed_face_attempts_lock_the_nis_and_are_logged(): void
    {
        $student = $this->createStudent();
        Setting::set('max_percobaan_wajah', '2');
        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertJsonPath('ok', true);

        $wrongDescriptors = ['descriptors' => array_fill(0, 3, array_fill(0, 128, 1.0))];
        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), $wrongDescriptors)
            ->assertOk()
            ->assertJsonPath('locked', false)
            ->assertJsonPath('percobaan_tersisa', 1);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), $wrongDescriptors)
            ->assertOk()
            ->assertJsonPath('locked', true)
            ->assertJsonPath('percobaan_tersisa', 0);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertJsonPath('locked', true);

        $this->assertDatabaseCount('attendance_logs', 2);
        $this->assertDatabaseMissing('attendances', ['student_id' => $student->id]);
        $this->assertNull(session('scan_siswa'));
    }

    public function test_attendance_after_entry_time_is_marked_late(): void
    {
        $student = $this->createStudent();
        Setting::set('jam_masuk', '07:00');
        Setting::set('batas_terlambat', '07:15');
        Setting::set('batas_scan', '09:00');
        $this->travelTo('2026-11-30 07:10:00');

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertJsonPath('ok', true);

        $this->actingAs($this->petugas)
            ->postJson(route('scan.wajah'), ['descriptors' => array_fill(0, 3, array_fill(0, 128, 0.0))])
            ->assertOk()
            ->assertJsonPath('status', 'terlambat');
    }

    public function test_nis_check_uses_the_configured_scan_cutoff(): void
    {
        $student = $this->createStudent();
        Setting::set('jam_masuk', '07:00');
        Setting::set('batas_terlambat', '07:15');
        Setting::set('batas_scan', '08:00');
        $this->travelTo('2026-11-30 08:01:00');

        $this->actingAs($this->petugas)
            ->postJson(route('scan.proses'), ['nis' => $student->nis])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('pesan', 'Sudah lewat batas jam scan (08:00), absensi ditolak.');

        $this->assertDatabaseMissing('attendances', ['student_id' => $student->id]);
    }
}
