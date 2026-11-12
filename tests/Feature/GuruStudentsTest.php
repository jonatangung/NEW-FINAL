<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruStudentsTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Kelas $kelasA;

    private Kelas $kelasB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->role('guru')->create();
        $teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => 'NIP-1']);

        $this->kelasA = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $teacherLain = Teacher::create(['user_id' => User::factory()->role('guru')->create()->id, 'nip' => 'NIP-2']);
        $this->kelasB = Kelas::create([
            'name' => 'VIII-B',
            'grade' => '8',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $teacherLain->id,
        ]);

        Student::create([
            'nis' => '2026001',
            'name' => 'Siswa Kelas A',
            'class_id' => $this->kelasA->id,
            'status' => 'aktif',
        ]);

        Student::create([
            'nis' => '2026002',
            'name' => 'Siswa Kelas B',
            'class_id' => $this->kelasB->id,
            'status' => 'aktif',
        ]);
    }

    public function test_guru_melihat_siswa_kelas_binaannya_saja(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.students.index'))
            ->assertOk()
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');
    }

    public function test_guru_dapat_memfilter_nama_atau_nis(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.students.index', ['q' => '2026001']))
            ->assertOk()
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Tidak ada data siswa.');
    }

    public function test_guru_tanpa_kelas_binaan_ditolak(): void
    {
        $guru = User::factory()->role('guru')->create();
        Teacher::create(['user_id' => $guru->id, 'nip' => 'NIP-3']);

        $this->actingAs($guru)
            ->get(route('guru.students.index'))
            ->assertForbidden();
    }

    public function test_role_lain_ditolak(): void
    {
        $this->actingAs(User::factory()->role('admin')->create())
            ->get(route('guru.students.index'))
            ->assertForbidden();
    }
}
