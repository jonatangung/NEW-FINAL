<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kepsek;

    private User $guru;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role('admin')->create();
        $this->kepsek = User::factory()->role('kepsek')->create();
        $this->guru = User::factory()->role('guru')->create();

        $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-1', 'name' => 'Wali Kelas']);
        $this->kelas = Kelas::create(['name' => 'VII-A', 'grade' => '7', 'academic_year' => '2026/2027', 'homeroom_teacher_id' => $teacher->id]);
    }

    public function test_admin_dan_kepsek_melihat_daftar_siswa(): void
    {
        $this->actingAs($this->admin)->get(route('admin.students.index'))->assertOk();
        $this->actingAs($this->kepsek)->get(route('admin.students.index'))->assertOk();
    }

    public function test_kepsek_read_only_tidak_bisa_membuka_form(): void
    {
        $this->actingAs($this->kepsek)->get(route('admin.students.create'))->assertStatus(403);
        $this->actingAs($this->kepsek)->get(route('admin.settings.edit'))->assertStatus(403);
    }

    public function test_guru_ditolak_dari_master_data(): void
    {
        $this->actingAs($this->guru)->get(route('admin.students.index'))->assertStatus(403);
    }

    public function test_admin_membuat_siswa_baru(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'nis' => '2026999',
            'name' => 'Siswa Baru',
            'class_id' => $this->kelas->id,
            'barcode_value' => 'SISWA-2026999',
            'status' => 'aktif',
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $this->assertDatabaseHas('students', ['nis' => '2026999', 'barcode_value' => 'SISWA-2026999']);
    }

    public function test_nis_duplikat_ditolak(): void
    {
        Student::create([
            'nis' => '2026001',
            'name' => 'Siswa Awal',
            'class_id' => $this->kelas->id,
            'barcode_value' => 'SISWA-2026001',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'nis' => '2026001',
            'name' => 'Siswa Duplikat',
            'class_id' => $this->kelas->id,
            'barcode_value' => 'SISWA-2026002',
            'status' => 'aktif',
        ]);

        $response->assertSessionHasErrors('nis');
    }

    public function test_admin_menyimpan_pengaturan(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'jam_masuk' => '07:00',
            'batas_terlambat' => '07:20',
            'batas_scan' => '09:00',
            'alpha_cutoff_time' => '15:00',
            'hari_sekolah' => '1-5',
            'face_threshold' => '0.45',
            'max_percobaan_wajah' => '2',
        ]);

        $response->assertRedirect(route('admin.settings.edit'));

        Setting::flushCache();

        $this->assertSame('07:20', Setting::get('batas_terlambat'));
        $this->assertSame('0.45', Setting::get('face_threshold'));
    }

    public function test_import_siswa_dari_file(): void
    {
        $csv = "nis,name,class_name,barcode_value\n"
            ."2026888,Siswa Import,VII-A,\n"
            ."2026889,Siswa Gagal,Kelas-Tidak-Ada,\n";

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv),
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('import_failed');

        $this->assertDatabaseHas('students', ['nis' => '2026888', 'barcode_value' => 'SISWA-2026888']);
        $this->assertDatabaseMissing('students', ['nis' => '2026889']);
    }

    public function test_import_menolak_file_selain_excel(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => UploadedFile::fake()->create('siswa.pdf', 10),
        ]);

        $response->assertSessionHasErrors('file');
    }
}
