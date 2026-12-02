<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentFaceSample;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role('admin')->create();
        $kelas = Kelas::create([
            'name' => 'VII-A',
            'grade' => '7',
            'academic_year' => '2026/2027',
        ]);
        $this->student = Student::create([
            'nis' => 'NIS-ENROLL-1',
            'name' => 'Siswa Uji',
            'class_id' => $kelas->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_can_save_three_valid_face_samples_with_unique_codes(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.face-enrollment.update', $this->student), [
                'sampel' => array_fill(0, 3, array_fill(0, 128, 0.1)),
            ]);

        $response->assertOk()
            ->assertJsonPath('sukses', true);

        $samples = StudentFaceSample::where('student_id', $this->student->id)->get();
        $this->assertCount(3, $samples);
        $this->assertCount(3, $samples->pluck('sample_code')->unique());
        $this->assertNotNull($samples->first()->created_at);
        $this->assertSame(128, count($samples->first()->descriptor));
        $this->assertArrayNotHasKey('descriptor', $samples->first()->toArray());
        $this->assertNotSame(
            json_encode(array_fill(0, 128, 0.1)),
            DB::table('student_face_samples')->where('id', $samples->first()->id)->value('descriptor')
        );

        $this->actingAs($this->admin)
            ->get(route('admin.face-enrollment.index', ['class_id' => $this->student->class_id]))
            ->assertOk()
            ->assertSee('Sudah')
            ->assertSee('3');
    }

    public function test_admin_cannot_save_fewer_than_three_samples(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.face-enrollment.update', $this->student), [
                'sampel' => array_fill(0, 2, array_fill(0, 128, 0.1)),
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('sampel');
        $this->assertDatabaseCount('student_face_samples', 0);
    }

    public function test_non_admin_cannot_save_face_samples(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->postJson(route('admin.face-enrollment.update', $this->student), [
                'sampel' => array_fill(0, 3, array_fill(0, 128, 0.1)),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('student_face_samples', 0);
    }
}
