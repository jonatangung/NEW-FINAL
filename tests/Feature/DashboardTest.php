<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kepsek;

    private User $guru;

    private User $petugas;

    private User $akunSiswa;

    private Student $siswa;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flushCache();

        $this->admin = User::factory()->role('admin')->create();
        $this->kepsek = User::factory()->role('kepsek')->create();
        $this->guru = User::factory()->role('guru')->create();
        $this->petugas = User::factory()->role('petugas')->create();
        $this->akunSiswa = User::factory()->role('siswa')->create();

        $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-1', 'name' => 'Wali Kelas']);
        $this->kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $this->siswa = Student::create([
            'user_id' => $this->akunSiswa->id,
            'nis' => '2026001',
            'name' => 'Siswa Uji Coba',
            'class_id' => $this->kelas->id,
            'barcode_value' => 'SISWA-2026001',
        ]);
    }

    public function test_admin_melihat_ringkasan_dashboard(): void
    {
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Siswa Aktif')
            ->assertSee('Belum Scan Hari Ini')
            ->assertSee('Wajah Belum Terdaftar');
    }

    public function test_kepsek_melihat_dashboard_read_only_dengan_filter_bulan(): void
    {
        $this->actingAs($this->kepsek)
            ->get('/dashboard?month=2026-09')
            ->assertOk()
            ->assertSee('Dashboard Kepala Sekolah')
            ->assertSee('Kehadiran per Kelas')
            ->assertSee('5 Kelas dengan Kehadiran Terendah')
            ->assertSee('VII-A')
            ->assertSee('hanya untuk membaca');
    }

    public function test_guru_hanya_melihat_kelas_binaannya(): void
    {
        $guruLain = User::factory()->role('guru')->create();
        $teacherLain = Teacher::create(['user_id' => $guruLain->id, 'nip' => 'NIP-2', 'name' => 'Wali Lain']);
        $kelasLain = Kelas::create([
            'name' => 'VIII-B',
            'grade' => '8',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $teacherLain->id,
        ]);
        Student::create([
            'nis' => '2026099',
            'name' => 'Siswa Kelas Lain',
            'class_id' => $kelasLain->id,
            'barcode_value' => 'SISWA-2026099',
        ]);

        $this->actingAs($this->guru)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Kelas VII-A')
            ->assertSee('Siswa Uji Coba')
            ->assertDontSee('Siswa Kelas Lain');
    }

    public function test_guru_tanpa_kelas_binaan_melihat_empty_state(): void
    {
        $guru = User::factory()->role('guru')->create();
        Teacher::create(['user_id' => $guru->id, 'nip' => 'NIP-3', 'name' => 'Tanpa Kelas']);

        $this->actingAs($guru)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('belum ditetapkan sebagai wali kelas');
    }

    public function test_petugas_melihat_scan_station_dan_role_lain_ditolak(): void
    {
        $this->actingAs($this->petugas)
            ->get('/scan-station')
            ->assertOk()
            ->assertSee('Pindai Barcode Siswa')
            ->assertSee('Kamera Verifikasi Wajah');

        $this->actingAs(User::factory()->role('siswa')->create())
            ->get('/scan-station')
            ->assertForbidden();
    }

    public function test_siswa_melihat_rekap_dan_kalender_sendiri(): void
    {
        Attendance::create([
            'student_id' => $this->siswa->id,
            'date' => now()->startOfMonth()->toDateString(),
            'check_in_at' => now()->startOfMonth()->setTime(7, 5),
            'status' => 'hadir',
            'method' => 'barcode_face',
        ]);

        $this->actingAs($this->akunSiswa)
            ->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Rekap Saya')
            ->assertSee('Kalender Kehadiran')
            ->assertSee('Ajukan Izin / Sakit');
    }

    public function test_akun_siswa_tanpa_data_siswa_melihat_empty_state(): void
    {
        $akun = User::factory()->role('siswa')->create();

        $this->actingAs($akun)
            ->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('belum terhubung ke data siswa');
    }

    public function test_siswa_dapat_mengajukan_izin(): void
    {
        $response = $this->actingAs($this->akunSiswa)->post('/siswa/izin-sakit', [
            'type' => 'izin',
            'date_from' => '2026-11-11',
            'date_to' => '2026-11-12',
            'reason' => 'Acara keluarga',
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $this->assertDatabaseHas('leave_requests', [
            'student_id' => $this->siswa->id,
            'type' => 'izin',
            'status' => 'pending',
            'reason' => 'Acara keluarga',
        ]);
    }

    public function test_pengajuan_izin_divalidasi(): void
    {
        $this->actingAs($this->akunSiswa)
            ->post('/siswa/izin-sakit', [
                'type' => 'libur',
                'date_from' => '2026-11-12',
                'date_to' => '2026-11-11',
                'reason' => '',
            ])
            ->assertSessionHasErrors(['type', 'date_to', 'reason']);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_siswa_tidak_melihat_pengajuan_siswa_lain(): void
    {
        $akunLain = User::factory()->role('siswa')->create();
        $siswaLain = Student::create([
            'user_id' => $akunLain->id,
            'nis' => '2026002',
            'name' => 'Siswa Lain',
            'class_id' => $this->kelas->id,
            'barcode_value' => 'SISWA-2026002',
        ]);

        LeaveRequest::create([
            'student_id' => $siswaLain->id,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-01',
            'type' => 'sakit',
            'reason' => 'Demam tinggi',
            'status' => 'approved',
        ]);

        $this->actingAs($this->akunSiswa)
            ->get('/siswa/izin-sakit')
            ->assertOk()
            ->assertDontSee('Demam tinggi');
    }

    public function test_route_absensi_dan_hak_akses_sesuai_role(): void
    {
        $this->actingAs($this->admin)->get('/admin/absensi')->assertOk()->assertSee('Daftar Absensi');
        $this->actingAs($this->guru)->get('/guru/absensi')->assertOk()->assertSee('Daftar Absensi');
        $this->actingAs($this->akunSiswa)->get('/siswa/absensi')->assertOk()->assertSee('Absensi Saya');
        $this->actingAs($this->admin)->get('/admin/log-scan')->assertOk();
        $this->actingAs($this->kepsek)->get('/laporan')->assertOk();
        $this->actingAs($this->guru)->get('/guru/izin-sakit')->assertOk();
        $this->actingAs($this->guru)->get('/admin/absensi')->assertForbidden();
        $this->actingAs($this->kepsek)->get('/admin/log-scan')->assertForbidden();
        $this->actingAs($this->akunSiswa)->get('/laporan')->assertForbidden();
    }

    public function test_admin_leave_request_actions_render_registered_routes(): void
    {
        $pengajuan = LeaveRequest::create([
            'student_id' => $this->siswa->id,
            'date_from' => '2026-11-11',
            'date_to' => '2026-11-11',
            'type' => 'izin',
            'reason' => 'Acara keluarga',
            'attachment' => 'izin-sakit/bukti.pdf',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.leave-requests.index'))
            ->assertOk()
            ->assertSee(route('admin.izin-sakit.attachment', $pengajuan->id))
            ->assertSee(route('admin.leave-requests.setujui', $pengajuan->id))
            ->assertSee(route('admin.leave-requests.tolak', $pengajuan->id));
    }

    public function test_persentase_dihitung_dari_hari_efektif(): void
    {
        $this->travelTo(Carbon::parse('2026-10-05 08:00:00'));

        // September 2026: 22 hari kerja (Sen-Jum), satu di antaranya libur.
        Holiday::create(['date' => '2026-09-07', 'description' => 'Libur uji coba']);

        foreach (range(1, 10) as $day) {
            Attendance::create([
                'student_id' => $this->siswa->id,
                'date' => sprintf('2026-09-%02d', $day),
                'check_in_at' => sprintf('2026-09-%02d 07:00:00', $day),
                'status' => 'hadir',
                'method' => 'barcode_face',
            ]);
        }

        $reports = app(ReportService::class);
        [$from, $to] = [Carbon::parse('2026-09-01'), Carbon::parse('2026-09-30')];

        $this->assertSame(21, $reports->hariEfektif($from, $to));
        $this->assertSame(47.6, $reports->persenHadir($from, $to, null, $this->siswa->id));
    }

    public function test_periode_berjalan_dibatasi_tanggal_proses_terakhir(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 08:00:00'));
        Setting::set('last_processed_date', '2026-11-05');

        $reports = app(ReportService::class);

        $this->assertSame('2026-11-05', $reports->effectiveEnd(Carbon::parse('2026-11-30'))->toDateString());
        $this->assertSame(4, $reports->hariEfektif(Carbon::parse('2026-11-02'), Carbon::parse('2026-11-30')));
    }
}
