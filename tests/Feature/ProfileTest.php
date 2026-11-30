<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_sidebar_item_uses_a_registered_route(): void
    {
        foreach (config('menu.items') as $item) {
            $this->assertTrue(
                Route::has($item['route']),
                "The sidebar route [{$item['route']}] is not registered."
            );
        }
    }

    public function test_profile_pages_render_for_every_authenticated_role(): void
    {
        foreach (User::ROLES as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route('profile.index'))
                ->assertOk()
                ->assertSee($user->username);

            $this->get(route('profile.edit'))
                ->assertOk()
                ->assertSee('Pengaturan Akun');
        }
    }

    public function test_guest_is_redirected_to_login_from_profile_routes(): void
    {
        $this->get(route('profile.index'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_user_can_update_their_own_profile(): void
    {
        $user = User::factory()->role('admin')->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'username' => 'nama.baru',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'username' => 'nama.baru',
            'role' => 'admin',
        ]);
    }

    public function test_user_cannot_update_profile_with_an_existing_username(): void
    {
        $user = User::factory()->role('admin')->create();
        $anotherUser = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'username' => $anotherUser->username,
            ])
            ->assertInvalid(['username']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
        ]);
    }

    public function test_header_profile_dropdown_membuka_modal_reset_password(): void
    {
        $user = User::factory()->role('admin')->create();

        $this->actingAs($user)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Reset Password')
            ->assertSee('data-bs-target="#modalResetPassword"', false)
            ->assertSee('Password Lama')
            ->assertDontSee('Pengaturan Akun');
    }

    public function test_user_dapat_reset_password_dengan_konfirmasi_yang_sama(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->post(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect($user->dashboardRoute())
            ->assertSessionHas('success', 'Password berhasil diperbarui.')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_password_menampilkan_alert_berhasil_di_atas(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->followingRedirects()
            ->post(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertOk()
            ->assertSee('alert alert-success alert-dismissible fade show', false)
            ->assertSee('Password berhasil diperbarui.');
    }

    public function test_reset_password_menolak_password_lama_yang_tidak_sesuai(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->post(route('profile.password.update'), [
                'current_password' => 'salahpassword',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect($user->dashboardRoute())
            ->assertSessionHas('error', 'Gagal memperbarui password. Periksa kembali input Anda.')
            ->assertSessionHasErrors([
                'current_password' => 'Password lama tidak sesuai.',
            ], null, 'resetPassword');

        $this->assertFalse(session('errors')->getBag('default')->any());
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->followingRedirects()
            ->post(route('profile.password.update'), [
                'current_password' => 'salahpassword',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertOk()
            ->assertSee('alert alert-danger alert-dismissible fade show', false)
            ->assertSee('Gagal memperbarui password.')
            ->assertSee('Password lama tidak sesuai.');
    }

    public function test_reset_password_menolak_konfirmasi_yang_tidak_sama(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->post(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordberbeda123',
            ])
            ->assertRedirect($user->dashboardRoute())
            ->assertSessionHasErrors([
                'password_confirmation' => 'Konfirmasi password harus sama dengan password baru.',
            ], null, 'resetPassword');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_password_menolak_password_kurang_dari_delapan_karakter(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->actingAs($user)
            ->from($user->dashboardRoute())
            ->post(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect($user->dashboardRoute())
            ->assertSessionHasErrors([
                'password' => 'Password baru minimal 8 karakter.',
            ], null, 'resetPassword');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_tamu_tidak_dapat_reset_password(): void
    {
        $user = User::factory()->role('guru')->create();

        $this->post(route('profile.password.update'), [
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
