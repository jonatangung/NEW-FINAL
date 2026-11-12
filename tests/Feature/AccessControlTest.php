<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $guruLain;

    private User $kepsek;

    private User $admin;

    private Student $siswaBinaan;

    private Student $siswaLain;

    private User $akunSiswa;

    private User $akunSiswaLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role('admin')->create();
        $this->kepsek = User::factory()->role('kepsek')->create();

        $this->guru = User::factory()->role('guru')->create();
        $this->guruLain = User::factory()->role('guru')->create();

        $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-1', 'name' => 'Wali Kelas']);
        Teacher::create(['user_id' => $this->guruLain->id, 'nip' => 'NIP-2', 'name' => 'Wali Kelas Lain']);

        $kelasA = Kelas::create(['name' => 'VII-A', 'grade' => '7', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $teacher->id]);
        $kelasB = Kelas::create(['name' => 'VII-B', 'grade' => '7', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $this->guruLain->teacher->id]);

        $this->akunSiswa = User::factory()->role('siswa')->create();
        $this->akunSiswaLain = User::factory()->role('siswa')->create();

        $this->siswaBinaan = Student::create([
            'user_id' => $this->akunSiswa->id,
            'nis' => 'NIS-A',
            'name' => 'Siswa Binaan',
            'class_id' => $kelasA->id,
            'barcode_value' => 'BC-A',
        ]);

        $this->siswaLain = Student::create([
            'user_id' => $this->akunSiswaLain->id,
            'nis' => 'NIS-B',
            'name' => 'Siswa Kelas Lain',
            'class_id' => $kelasB->id,
            'barcode_value' => 'BC-B',
        ]);
    }

    public function test_guru_hanya_melihat_siswa_kelas_binaannya(): void
    {
        $this->assertTrue($this->guru->can('view', $this->siswaBinaan));
        $this->assertFalse($this->guru->can('view', $this->siswaLain));

        $visible = Student::visibleTo($this->guru)->pluck('id');

        $this->assertEquals([$this->siswaBinaan->id], $visible->all());
    }

    public function test_guru_tidak_bisa_mengubah_data_master(): void
    {
        $this->assertFalse($this->guru->can('create', Student::class));
        $this->assertFalse($this->guru->can('update', $this->siswaBinaan));
        $this->assertFalse($this->guru->can('delete', $this->siswaBinaan));
    }

    public function test_guru_hanya_bisa_koreksi_absensi_kelasnya(): void
    {
        $absenA = Attendance::create([
            'student_id' => $this->siswaBinaan->id,
            'date' => now()->toDateString(),
            'status' => 'alpha',
            'method' => 'system',
        ]);

        $absenB = Attendance::create([
            'student_id' => $this->siswaLain->id,
            'date' => now()->toDateString(),
            'status' => 'alpha',
            'method' => 'system',
        ]);

        $this->assertTrue($this->guru->can('update', $absenA));
        $this->assertFalse($this->guru->can('update', $absenB));
        $this->assertTrue($this->admin->can('update', $absenB));
    }

    public function test_kepsek_read_only(): void
    {
        $this->assertTrue($this->kepsek->can('viewAny', Student::class));
        $this->assertTrue($this->kepsek->can('view', $this->siswaLain));
        $this->assertFalse($this->kepsek->can('create', Student::class));
        $this->assertFalse($this->kepsek->can('update', $this->siswaLain));
        $this->assertFalse($this->kepsek->can('delete', $this->siswaLain));
    }

    public function test_siswa_hanya_melihat_data_miliknya(): void
    {
        $absenSendiri = Attendance::create([
            'student_id' => $this->siswaBinaan->id,
            'date' => now()->toDateString(),
            'status' => 'hadir',
            'method' => 'barcode_face',
        ]);

        $absenOrangLain = Attendance::create([
            'student_id' => $this->siswaLain->id,
            'date' => now()->toDateString(),
            'status' => 'hadir',
            'method' => 'barcode_face',
        ]);

        $this->assertTrue($this->akunSiswa->can('view', $absenSendiri));
        $this->assertFalse($this->akunSiswa->can('view', $absenOrangLain));
        $this->assertFalse($this->akunSiswa->can('update', $absenSendiri));

        $this->assertEquals(
            [$absenSendiri->id],
            Attendance::visibleTo($this->akunSiswa)->pluck('id')->all()
        );
    }

    public function test_siswa_bisa_mengajukan_izin_tidak_bisa_meninjau(): void
    {
        $izin = LeaveRequest::create([
            'student_id' => $this->siswaBinaan->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'type' => 'sakit',
            'reason' => 'Demam',
        ]);

        $this->assertTrue($this->akunSiswa->can('create', LeaveRequest::class));
        $this->assertTrue($this->akunSiswa->can('view', $izin));
        $this->assertFalse($this->akunSiswa->can('review', $izin));
        $this->assertTrue($this->guru->can('review', $izin));
        $this->assertFalse($this->guruLain->can('review', $izin));
    }

    public function test_petugas_hanya_kepentingan_scan(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->assertTrue($petugas->can('create', Attendance::class));
        $this->assertFalse($petugas->can('viewAny', Student::class));
        $this->assertFalse($petugas->can('update', Attendance::create([
            'student_id' => $this->siswaBinaan->id,
            'date' => now()->toDateString(),
            'status' => 'alpha',
            'method' => 'system',
        ])));
    }

    public function test_scope_leave_request_per_role(): void
    {
        LeaveRequest::create([
            'student_id' => $this->siswaBinaan->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'type' => 'izin',
            'reason' => 'Acara keluarga',
        ]);

        LeaveRequest::create([
            'student_id' => $this->siswaLain->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'type' => 'izin',
            'reason' => 'Acara keluarga',
        ]);

        $this->assertCount(1, LeaveRequest::visibleTo($this->guru)->get());
        $this->assertCount(1, LeaveRequest::visibleTo($this->akunSiswa)->get());
        $this->assertCount(2, LeaveRequest::visibleTo($this->admin)->get());
    }
}
