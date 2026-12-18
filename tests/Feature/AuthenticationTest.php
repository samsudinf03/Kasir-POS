<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_email_and_redirects_to_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@test.com',
            'username' => 'adminuser',
        ]);

        Livewire::test(Login::class)
            ->set('identity', 'admin@test.com')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_kasir_can_login_with_username_and_redirects_to_pos(): void
    {
        $kasir = User::factory()->kasir()->create([
            'email' => 'kasir@test.com',
            'username' => 'kasir01',
        ]);

        Livewire::test(Login::class)
            ->set('identity', 'kasir01')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('pos'));

        $this->assertAuthenticatedAs($kasir);
    }

    public function test_login_fails_with_wrong_password_or_inactive_user(): void
    {
        User::factory()->kasir()->create([
            'username' => 'kasir_aktif',
        ]);

        Livewire::test(Login::class)
            ->set('identity', 'kasir_aktif')
            ->set('password', 'salah')
            ->call('login')
            ->assertHasErrors(['identity']);

        $this->assertGuest();

        User::factory()->kasir()->create([
            'username' => 'kasir_nonaktif',
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->set('identity', 'kasir_nonaktif')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors(['identity']);

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->kasir()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_kasir_cannot_access_admin_routes(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(route('pos'))->assertOk();
        $this->actingAs($kasir)->get(route('transactions.index'))->assertOk();

        $this->actingAs($kasir)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($kasir)->get(route('products.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('stock.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('users.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('settings.index'))->assertForbidden();
    }
}
