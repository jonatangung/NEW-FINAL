<?php

namespace Tests\Feature;

use App\Models\JabatanGuru;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\JabatanGuruSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JabatanGuruTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_an_unused_job_title(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.jabatan-guru.create'))
            ->assertOk()
            ->assertSee('Kode Unik');

        $this->actingAs($admin)
            ->post(route('admin.jabatan-guru.store'), [
                'nama' => 'Koordinator Percontohan',
                'kode' => 'koordinator-percontohan',
                'level_akses' => JabatanGuru::LEVEL_ABSENSI,
            ])
            ->assertRedirect(route('admin.jabatan-guru.index'));

        $jabatan = JabatanGuru::query()->where('kode', 'koordinator-percontohan')->sole();

        $this->actingAs($admin)
            ->get(route('admin.jabatan-guru.index'))
            ->assertOk()
            ->assertSee('Kelola Jabatan Guru')
            ->assertSee('Koordinator Percontohan');

        $this->assertDatabaseHas('jabatan_guru', [
            'id' => $jabatan->id,
            'nama' => 'Koordinator Percontohan',
            'level_akses' => JabatanGuru::LEVEL_ABSENSI,
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.jabatan-guru.update', $jabatan), [
                'nama' => 'Koordinator Baru',
                'kode' => 'koordinator-baru',
                'level_akses' => JabatanGuru::LEVEL_SEMUA_KELAS,
            ])
            ->assertRedirect(route('admin.jabatan-guru.index'));

        $this->assertDatabaseHas('jabatan_guru', [
            'id' => $jabatan->id,
            'nama' => 'Koordinator Baru',
            'kode' => 'koordinator-baru',
            'level_akses' => JabatanGuru::LEVEL_SEMUA_KELAS,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.jabatan-guru.destroy', $jabatan))
            ->assertRedirect(route('admin.jabatan-guru.index'));

        $this->assertDatabaseMissing('jabatan_guru', ['id' => $jabatan->id]);
    }

    public function test_admin_cannot_delete_a_job_title_assigned_to_a_teacher_but_can_deactivate_it(): void
    {
        $admin = User::factory()->role('admin')->create();
        $teacher = $this->createTeacher();
        $jabatan = $this->createJobTitle();
        $teacher->jabatanGuru()->attach($jabatan);

        $this->actingAs($admin)
            ->from(route('admin.jabatan-guru.index'))
            ->delete(route('admin.jabatan-guru.destroy', $jabatan))
            ->assertRedirect(route('admin.jabatan-guru.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($jabatan);

        $this->actingAs($admin)
            ->patch(route('admin.jabatan-guru.toggle', $jabatan))
            ->assertRedirect(route('admin.jabatan-guru.index'));

        $this->assertDatabaseHas('jabatan_guru', [
            'id' => $jabatan->id,
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $jabatan->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.teachers.update', $teacher), [
                'user_id' => $teacher->user_id,
                'nip' => $teacher->nip,
                'name' => $teacher->name,
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $jabatan->id,
        ]);
    }

    public function test_admin_can_assign_multiple_active_job_titles_to_a_teacher(): void
    {
        $admin = User::factory()->role('admin')->create();
        $user = User::factory()->role('guru')->create();
        $waliKelas = $this->createJobTitle('wali-kelas', JabatanGuru::LEVEL_KELAS_SENDIRI);
        $guruPiket = $this->createJobTitle('guru-piket', JabatanGuru::LEVEL_ABSENSI, true, 'Guru Piket');

        $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'user_id' => $user->id,
                'nip' => 'NIP-MULTI-1',
                'name' => 'Guru Uji',
                'jabatan_ids' => [$waliKelas->id, $guruPiket->id],
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $teacher = Teacher::query()->where('user_id', $user->id)->sole();

        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $waliKelas->id,
        ]);
        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $guruPiket->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.edit', $teacher))
            ->assertOk()
            ->assertSee('Jabatan Guru')
            ->assertSee('Guru Piket');

        $this->actingAs($admin)
            ->put(route('admin.teachers.update', $teacher), [
                'user_id' => $user->id,
                'nip' => 'NIP-MULTI-1',
                'name' => 'Guru Uji',
                'jabatan_ids' => [$waliKelas->id],
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $waliKelas->id,
        ]);
        $this->assertDatabaseMissing('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $guruPiket->id,
        ]);
    }

    public function test_admin_can_assign_job_title_from_single_select_to_a_teacher(): void
    {
        $admin = User::factory()->role('admin')->create();
        $user = User::factory()->role('guru')->create();
        $waliKelas = $this->createJobTitle('wali-kelas-select', JabatanGuru::LEVEL_KELAS_SENDIRI);

        $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'user_id' => $user->id,
                'nip' => 'NIP-SELECT-1',
                'name' => 'Guru Select',
                'jabatan_id' => $waliKelas->id,
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $teacher = Teacher::query()->where('user_id', $user->id)->sole();

        $this->assertDatabaseHas('guru_jabatan', [
            'guru_id' => $teacher->id,
            'jabatan_id' => $waliKelas->id,
        ]);
    }

    public function test_admin_can_save_teacher_without_selecting_job_title(): void
    {
        $admin = User::factory()->role('admin')->create();
        $user = User::factory()->role('guru')->create();

        $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'user_id' => $user->id,
                'nip' => 'NIP-SELECT-2',
                'name' => 'Guru Tanpa Jabatan',
                'jabatan_id' => '',
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $teacher = Teacher::query()->where('user_id', $user->id)->sole();

        $this->assertDatabaseMissing('guru_jabatan', ['guru_id' => $teacher->id]);
    }

    public function test_inactive_job_titles_cannot_be_assigned_to_a_teacher(): void
    {
        $admin = User::factory()->role('admin')->create();
        $user = User::factory()->role('guru')->create();
        $jabatan = $this->createJobTitle('jabatan-nonaktif', JabatanGuru::LEVEL_ABSENSI, false);

        $this->actingAs($admin)
            ->from(route('admin.teachers.create'))
            ->post(route('admin.teachers.store'), [
                'user_id' => $user->id,
                'nip' => 'NIP-NONAKTIF-1',
                'name' => 'Guru Uji',
                'jabatan_ids' => [$jabatan->id],
            ])
            ->assertRedirect(route('admin.teachers.create'))
            ->assertSessionHasErrors(['jabatan_ids.0']);

        $this->assertDatabaseMissing('teachers', ['user_id' => $user->id]);
    }

    public function test_seed_creates_the_fifteen_initial_job_titles_with_expected_access_levels(): void
    {
        $this->seed(JabatanGuruSeeder::class);
        $this->seed(JabatanGuruSeeder::class);

        $this->assertDatabaseCount('jabatan_guru', 15);
        $this->assertSame([
            'Wali Kelas',
            'Kepala Sekolah',
            'Guru Pembelajar',
            'Guru Kesiswaan',
            'Guru Keamanan',
            'Guru BK',
            'Guru Keagamaan',
            'Guru PJOK',
            'Guru Kurikulum',
            'Guru Sarana Prasarana',
            'Guru Humas',
            'Guru Perpustakaan',
            'Guru Piket',
            'Guru Ekstrakurikuler',
            'Guru Laboratorium',
        ], JabatanGuru::query()->orderBy('id')->pluck('nama')->all());
        $this->assertDatabaseHas('jabatan_guru', [
            'nama' => 'Wali Kelas',
            'kode' => 'wali-kelas',
            'level_akses' => JabatanGuru::LEVEL_KELAS_SENDIRI,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('jabatan_guru', [
            'nama' => 'Kepala Sekolah',
            'kode' => 'kepala-sekolah',
            'level_akses' => JabatanGuru::LEVEL_SEMUA_KELAS,
            'aktif' => true,
        ]);
    }

    public function test_only_admin_can_manage_job_titles(): void
    {
        $jabatan = $this->createJobTitle();

        foreach (['kepsek', 'petugas', 'guru'] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route('admin.jabatan-guru.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.jabatan-guru.toggle', $jabatan))
                ->assertForbidden();
        }
    }

    public function test_job_title_submenu_is_visible_only_to_admin(): void
    {
        $admin = User::factory()->role('admin')->create();
        $kepsek = User::factory()->role('kepsek')->create();

        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertSee('Kelola Jabatan');

        $this->actingAs($kepsek)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertDontSee('Kelola Jabatan');
    }

    private function createTeacher(): Teacher
    {
        $user = User::factory()->role('guru')->create();

        return Teacher::create([
            'user_id' => $user->id,
            'nip' => 'NIP-'.fake()->unique()->numerify('#####'),
        ]);
    }

    private function createJobTitle(
        string $code = 'jabatan-uji',
        string $accessLevel = JabatanGuru::LEVEL_ABSENSI,
        bool $active = true,
        string $name = 'Jabatan Uji',
    ): JabatanGuru {
        return JabatanGuru::create([
            'nama' => $name,
            'kode' => $code,
            'level_akses' => $accessLevel,
            'aktif' => $active,
        ]);
    }
}
