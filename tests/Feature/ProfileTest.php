<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
