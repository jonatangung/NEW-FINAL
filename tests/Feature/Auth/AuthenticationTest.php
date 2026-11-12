<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun Anda');
    }

    public function test_users_can_authenticate_using_username(): void
    {
        $user = User::factory()->role('admin')->create(['username' => 'admin1']);

        $response = $this->post('/login', [
            'username' => 'admin1',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_redirected_to_role_dashboard_after_login(): void
    {
        $petugas = User::factory()->role('petugas')->create(['username' => 'petugas1']);

        $response = $this->post('/login', [
            'username' => 'petugas1',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('scan.station', absolute: false));
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'username' => 'nonaktif',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create(['username' => 'guru1']);

        $this->post('/login', [
            'username' => 'guru1',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->role('admin')->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));
    }

    public function test_user_without_role_access_gets_403(): void
    {
        $guru = User::factory()->role('guru')->create();

        $response = $this->actingAs($guru)->get('/dashboard');

        $response->assertStatus(403);
    }

    public function test_role_dashboards_render(): void
    {
        $routes = [
            'admin' => ['/dashboard', 'Dashboard'],
            'kepsek' => ['/dashboard', 'Dashboard'],
            'guru' => ['/guru/dashboard', 'Dashboard Guru'],
            'petugas' => ['/scan-station', 'Scan Station'],
            'siswa' => ['/siswa/dashboard', 'Rekap Saya'],
        ];

        foreach ($routes as $role => [$url, $title]) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee($title);
        }
    }

    public function test_is_online_set_to_false_on_logout(): void
    {
        $user = User::factory()->role('admin')->create(['is_active' => true]);

        $this->actingAs($user)->post('/logout');

        $user->refresh();
        $this->assertFalse($user->is_online);
        $this->assertTrue($user->is_active);
    }
}
