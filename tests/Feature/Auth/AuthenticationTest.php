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
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_customer_sessions_require_a_new_login_on_the_next_day(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->travelTo(now()->startOfDay()->addHours(10));

        $this->post('/client/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user, 'client');
        $this->travelTo(now()->addDay());

        $this->get('/client/booking')
            ->assertRedirect(route('client.login', absolute: false));

        $this->assertGuest('client');
    }

    public function test_backend_sessions_require_a_new_login_on_the_next_day(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->travelTo(now()->startOfDay()->addHours(10));

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ])->assertRedirect(route('admin.dashboard.index', ['ctx' => 'admin'], absolute: false));

        $this->assertAuthenticatedAs($user, 'admin');
        $this->travelTo(now()->addDay());

        $this->get('/admin/dashboard?ctx=admin')
            ->assertRedirect(route('admin.login', ['ctx' => 'admin'], absolute: false));

        $this->assertGuest('admin');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
