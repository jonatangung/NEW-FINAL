<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\SesiAbsensi;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFaceSample;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_an_active_session_without_receiving_face_descriptors(): void
    {
        $kelas = $this->createClass();
        $this->createStudent($kelas, 'Siswa Rahasia');
        $sesi = $this->createSession($kelas);

        $this->get(route('qr-verifikasi.show', $sesi->token))
            ->assertOk()
            ->assertViewIs('qr-verifikasi.show')
            ->assertSee('Verifikasi Kehadiran')
            ->assertDontSee('Siswa Rahasia')
            ->assertViewMissing('students');
    }

    public function test_invalid_closed_and_expired_tokens_are_rejected(): void
    {
        $closed = $this->createSession(null, ['status' => 'ditutup']);
        $expired = $this->createSession(null, ['expired_at' => now()->subSecond()]);

        $this->get(route('qr-verifikasi.show', str_repeat('a', 64)))
            ->assertNotFound();

        $this->get(route('qr-verifikasi.show', $closed->token))
            ->assertGone();

        $this->postJson(route('qr-verifikasi.store', $expired->token), [])
            ->assertGone();
    }

    public function test_cek_nis_mengembalikan_nama_siswa_yang_valid(): void
    {
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas, 'Siswa Uji');
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.cek-nis', $sesi->token), ['nis' => $siswa->nis])
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('nama', 'Siswa Uji');
    }

    public function test_cek_nis_menolak_nis_yang_tidak_dikenal(): void
    {
        $kelas = $this->createClass();
        $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.cek-nis', $sesi->token), ['nis' => 'NIS-SALAH'])
            ->assertUnprocessable()
            ->assertJsonPath('sukses', false);
    }

    public function test_cek_nis_menolak_siswa_di_luar_kelas_sesi(): void
    {
        $kelasSesi = $this->createClass('VII-A');
        $kelasLain = $this->createClass('VII-B');
        $siswaLain = $this->createStudent($kelasLain);
        $sesi = $this->createSession($kelasSesi);

        $this->postJson(route('qr-verifikasi.cek-nis', $sesi->token), ['nis' => $siswaLain->nis])
            ->assertUnprocessable()
            ->assertJsonPath('sukses', false);
    }

    public function test_cek_nis_menolak_siswa_tanpa_sampel_wajah(): void
    {
        $kelas = $this->createClass();
        $siswa = Student::create([
            'nis' => 'NIS-TANPA-WAJAH',
            'name' => 'Siswa Tanpa Wajah',
            'class_id' => $kelas->id,
            'status' => 'aktif',
        ]);
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.cek-nis', $sesi->token), ['nis' => $siswa->nis])
            ->assertUnprocessable()
            ->assertJsonPath('sukses', false);
    }

    public function test_matching_face_creates_attendance_for_the_nis_owner(): void
    {
        $this->travelTo('2026-11-11 07:10:00');
        Setting::set('batas_terlambat', '07:15');
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload($siswa->nis))
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('nama', $siswa->name);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswa->id,
            'date' => '2026-11-11 00:00:00',
            'check_in_at' => '2026-11-11 07:10:00',
            'status' => 'hadir',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
        ]);
    }

    public function test_matching_face_is_marked_late_after_the_configured_deadline(): void
    {
        $this->travelTo('2026-11-11 07:16:00');
        Setting::set('batas_terlambat', '07:15');
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload($siswa->nis))
            ->assertOk()
            ->assertJsonPath('sukses', true);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswa->id,
            'status' => 'terlambat',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
        ]);
    }

    public function test_store_rejects_unknown_nis_even_with_matching_face(): void
    {
        $kelas = $this->createClass();
        $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload('NIS-SALAH'))
            ->assertOk()
            ->assertJsonPath('sukses', false)
            ->assertJsonPath('percobaan_tersisa', 4);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_face_of_another_student_does_not_match_the_nis_owner(): void
    {
        $kelas = $this->createClass();
        $siswaA = $this->createStudent($kelas, 'Siswa A');
        $siswaB = $this->createStudent($kelas, 'Siswa B');
        $sesi = $this->createSession($kelas);

        // Wajah siswa B (descriptor 0.9) tidak boleh membuat absensi untuk NIS siswa A
        StudentFaceSample::where('student_id', $siswaB->id)->update([
            'descriptor' => json_encode(array_fill(0, 128, 0.9)),
        ]);

        $this->postJson(
            route('qr-verifikasi.store', $sesi->token),
            $this->verificationPayload($siswaA->nis, array_fill(0, 128, 0.9))
        )
            ->assertOk()
            ->assertJsonPath('sukses', false);

        $this->assertDatabaseMissing('attendances', ['student_id' => $siswaA->id]);
        $this->assertDatabaseMissing('attendances', ['student_id' => $siswaB->id]);
    }

    public function test_students_outside_the_session_class_cannot_be_verified(): void
    {
        $kelasSesi = $this->createClass('VII-A');
        $kelasLain = $this->createClass('VII-B');
        $siswaLain = $this->createStudent($kelasLain);
        $sesi = $this->createSession($kelasSesi);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload($siswaLain->nis))
            ->assertOk()
            ->assertJsonPath('sukses', false)
            ->assertJsonPath('percobaan_tersisa', 4);

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $siswaLain->id,
        ]);
    }

    public function test_session_for_all_classes_can_verify_students_from_any_class(): void
    {
        $kelas = $this->createClass('VII-B');
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession(null);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload($siswa->nis))
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonPath('nama', $siswa->name);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswa->id,
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
        ]);
    }

    public function test_failed_verification_is_limited_to_five_attempts_per_nis(): void
    {
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);
        $wrongPayload = $this->verificationPayload($siswa->nis, array_fill(0, 128, 0.9));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->postJson(route('qr-verifikasi.store', $sesi->token), $wrongPayload)
                ->assertOk()
                ->assertJsonPath('percobaan_tersisa', 5 - $attempt);
        }

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $wrongPayload)
            ->assertTooManyRequests()
            ->assertJsonPath('percobaan_tersisa', 0);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_attempts_are_counted_per_nis_not_per_session(): void
    {
        $kelas = $this->createClass();
        $siswaA = $this->createStudent($kelas, 'Siswa A');
        $siswaB = $this->createStudent($kelas, 'Siswa B');
        $sesi = $this->createSession($kelas);
        $wrongPayloadA = $this->verificationPayload($siswaA->nis, array_fill(0, 128, 0.9));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('qr-verifikasi.store', $sesi->token), $wrongPayloadA);
        }

        // NIS lain masih punya jatah percobaan sendiri
        $this->postJson(route('qr-verifikasi.store', $sesi->token), $this->verificationPayload($siswaB->nis, array_fill(0, 128, 0.9)))
            ->assertOk()
            ->assertJsonPath('percobaan_tersisa', 4);
    }

    public function test_duplicate_attendance_is_rejected_without_creating_another_record(): void
    {
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);
        $payload = $this->verificationPayload($siswa->nis);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $payload)
            ->assertOk()
            ->assertJsonPath('sukses', true);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $payload)
            ->assertConflict()
            ->assertJsonPath('sukses', false);

        $this->assertSame(1, Attendance::query()
            ->where('student_id', $siswa->id)
            ->where('sesi_absensi_id', $sesi->id)
            ->count());
    }

    public function test_invalid_descriptor_is_rejected_before_it_counts_as_an_attempt(): void
    {
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);
        $payload = $this->verificationPayload($siswa->nis);
        $payload['descriptor'] = array_fill(0, 127, 0.0);

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['descriptor']);

        $this->postJson(
            route('qr-verifikasi.store', $sesi->token),
            $this->verificationPayload($siswa->nis, array_fill(0, 128, 0.9))
        )
            ->assertOk()
            ->assertJsonPath('percobaan_tersisa', 4);
    }

    public function test_liveness_failure_consumes_one_attempt_without_saving_attendance(): void
    {
        $kelas = $this->createClass();
        $siswa = $this->createStudent($kelas);
        $sesi = $this->createSession($kelas);
        $payload = $this->verificationPayload($siswa->nis);
        $payload['liveness_passed'] = false;

        $this->postJson(route('qr-verifikasi.store', $sesi->token), $payload)
            ->assertOk()
            ->assertJsonPath('percobaan_tersisa', 4);

        $this->assertDatabaseCount('attendances', 0);
    }

    /**
     * @return array{nis: string, descriptor: array<int, float>, liveness_passed: bool}
     */
    private function verificationPayload(string $nis, ?array $descriptor = null): array
    {
        return [
            'nis' => $nis,
            'descriptor' => $descriptor ?? array_fill(0, 128, 0.0),
            'liveness_passed' => true,
        ];
    }

    private function createClass(string $name = 'VII-A'): Kelas
    {
        return Kelas::create([
            'name' => $name,
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
    }

    private function createStudent(Kelas $kelas, string $name = 'Siswa Uji'): Student
    {
        $student = Student::create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => $name,
            'class_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        foreach ([0.0, 0.01, -0.01] as $urut => $offset) {
            StudentFaceSample::create([
                'student_id' => $student->id,
                'urut' => $urut,
                'descriptor' => array_fill(0, 128, $offset),
            ]);
        }

        return $student;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createSession(?Kelas $kelas, array $attributes = []): SesiAbsensi
    {
        $petugas = User::factory()->role('petugas')->create();

        return SesiAbsensi::create(array_merge([
            'kelas_id' => $kelas?->id,
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ], $attributes));
    }
}
