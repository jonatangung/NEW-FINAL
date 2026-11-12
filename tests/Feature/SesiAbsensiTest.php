<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\SesiAbsensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SesiAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_create_a_qr_session_for_a_selected_class(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(8, 0));
        $petugas = User::factory()->role('petugas')->create();
        $kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);

        $response = $this->actingAs($petugas)->post(route('petugas.qr-verifikasi.store'), [
            'kelas_id' => $kelas->id,
        ]);

        $response->assertRedirect(route('petugas.qr-verifikasi.index'))
            ->assertSessionHasNoErrors();

        $sesi = SesiAbsensi::query()->sole();

        $this->assertSame($kelas->id, $sesi->kelas_id);
        $this->assertSame($petugas->id, $sesi->petugas_id);
        $this->assertSame('aktif', $sesi->status);
        $this->assertSame('2026-11-11', $sesi->tanggal->toDateString());
        $this->assertSame(now()->addMinutes(15)->timestamp, $sesi->expired_at->timestamp);
        $this->assertSame(64, strlen($sesi->token));

        $this->actingAs($petugas)
            ->get(route('petugas.qr-verifikasi.index'))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64')
            ->assertSee('Sesi berakhir dalam')
            ->assertSee('Tutup Sesi');
    }

    public function test_petugas_can_create_a_session_for_all_classes(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->post(route('petugas.qr-verifikasi.store'))
            ->assertRedirect(route('petugas.qr-verifikasi.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sesi_absensi', [
            'petugas_id' => $petugas->id,
            'kelas_id' => null,
            'status' => 'aktif',
        ]);
    }

    public function test_active_session_must_be_closed_before_another_is_created(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $sesi = SesiAbsensi::create([
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);

        $this->actingAs($petugas)
            ->from(route('petugas.qr-verifikasi.index'))
            ->post(route('petugas.qr-verifikasi.store'))
            ->assertRedirect(route('petugas.qr-verifikasi.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sesi_absensi', 1);
        $this->assertDatabaseHas('sesi_absensi', ['id' => $sesi->id, 'status' => 'aktif']);
    }

    public function test_closed_or_foreign_sessions_cannot_be_reopened_or_closed_by_another_petugas(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $petugasLain = User::factory()->role('petugas')->create();
        $sesi = SesiAbsensi::create([
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);

        $this->actingAs($petugasLain)
            ->post(route('petugas.qr-verifikasi.close', $sesi->id))
            ->assertNotFound();

        $this->actingAs($petugas)
            ->post(route('petugas.qr-verifikasi.close', $sesi->id))
            ->assertRedirect(route('petugas.qr-verifikasi.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sesi_absensi', ['id' => $sesi->id, 'status' => 'ditutup']);
    }

    public function test_only_petugas_can_access_qr_session_routes(): void
    {
        foreach (['admin', 'kepsek', 'guru', 'siswa'] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route('petugas.qr-verifikasi.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('petugas.qr-verifikasi.store'))
                ->assertForbidden();
        }
    }

    public function test_guest_is_redirected_from_qr_session_routes(): void
    {
        $this->get(route('petugas.qr-verifikasi.index'))
            ->assertRedirect(route('login'));
    }

    public function test_qr_verification_menu_is_only_configured_for_petugas(): void
    {
        $menu = collect(config('menu.items'))->firstWhere('route', 'petugas.qr-verifikasi.index');

        $this->assertNotNull($menu);
        $this->assertSame('QR Verifikasi Kehadiran', $menu['label']);
        $this->assertSame(['petugas'], $menu['roles']);
        $this->assertNull(collect(config('menu.items'))->firstWhere('route', 'admin.kartu-barcode.index'));
    }

    public function test_invalid_class_cannot_create_a_qr_session(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->post(route('petugas.qr-verifikasi.store'), ['kelas_id' => 99999])
            ->assertSessionHasErrors(['kelas_id']);

        $this->assertDatabaseCount('sesi_absensi', 0);
    }

    public function test_a_student_can_only_have_one_attendance_record_per_day(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
        $siswa = Student::create([
            'nis' => 'NIS-001',
            'name' => 'Siswa Uji',
            'class_id' => $kelas->id,
        ]);
        $sesi = SesiAbsensi::create([
            'kelas_id' => $kelas->id,
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);
        $record = [
            'student_id' => $siswa->id,
            'date' => today()->toDateString(),
            'check_in_at' => now(),
            'status' => 'hadir',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
            'recorded_by' => $petugas->id,
        ];

        DB::table('attendances')->insert($record);

        $this->expectException(QueryException::class);

        DB::table('attendances')->insert($record);
    }

    public function test_petugas_menerima_notifikasi_kehadiran_dari_sesi_aktifnya(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $petugasLain = User::factory()->role('petugas')->create();
        $kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
        $siswa = Student::create([
            'nis' => 'NIS-001',
            'name' => 'Siswa Uji',
            'class_id' => $kelas->id,
        ]);
        $siswaLain = Student::create([
            'nis' => 'NIS-002',
            'name' => 'Siswa Lain',
            'class_id' => $kelas->id,
        ]);
        $sesi = SesiAbsensi::create([
            'kelas_id' => $kelas->id,
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);
        $sesiLain = SesiAbsensi::create([
            'kelas_id' => $kelas->id,
            'petugas_id' => $petugasLain->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);

        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today()->toDateString(),
            'check_in_at' => now(),
            'status' => 'hadir',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
            'recorded_by' => $petugas->id,
        ]);
        Attendance::create([
            'student_id' => $siswaLain->id,
            'date' => today()->toDateString(),
            'check_in_at' => now(),
            'status' => 'hadir',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesiLain->id,
            'recorded_by' => $petugasLain->id,
        ]);

        $this->actingAs($petugas)
            ->getJson(route('petugas.qr-verifikasi.notifikasi'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Siswa Uji')
            ->assertJsonPath('data.0.kelas', 'VII-A');

        $this->actingAs($petugasLain)
            ->getJson(route('petugas.qr-verifikasi.notifikasi'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_notifikasi_hanya_berisi_sesi_aktif(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
        $siswa = Student::create([
            'nis' => 'NIS-001',
            'name' => 'Siswa Uji',
            'class_id' => $kelas->id,
        ]);
        $sesi = SesiAbsensi::create([
            'kelas_id' => $kelas->id,
            'petugas_id' => $petugas->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'ditutup',
        ]);

        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today()->toDateString(),
            'check_in_at' => now(),
            'status' => 'hadir',
            'method' => 'qr_face',
            'sesi_absensi_id' => $sesi->id,
            'recorded_by' => $petugas->id,
        ]);

        $this->actingAs($petugas)
            ->getJson(route('petugas.qr-verifikasi.notifikasi'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
