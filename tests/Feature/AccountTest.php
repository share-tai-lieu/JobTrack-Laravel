<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_register_login_logout_and_block_suspended_account(): void
    {
        $this->get('/')->assertOk()->assertSee('Dùng thử miễn phí');
        $this->get('/dashboard')->assertRedirect('/login');
        $credentials = ['email' => '  DEMO@example.test ', 'password' => 'test-only-2026'];
        $payload = $credentials + ['name' => 'An', 'password_confirmation' => $credentials['password'], 'role' => 'admin'];
        $this->post('/register', $payload)->assertRedirect('/dashboard');
        $user = User::sole();
        $this->assertSame('candidate', $user->role);
        $this->assertSame('demo@example.test', $user->email);
        $this->assertTrue(Hash::check($credentials['password'], $user->password));
        $this->get('/dashboard')->assertOk()->assertSee('Thêm hồ sơ đầu tiên');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/register', $payload)->assertSessionHasErrors('email');
        $this->post('/login', $credentials)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $user->status = 'suspended';
        $user->save();
        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->assertGuest();
        $this->post('/login', $credentials)->assertSessionHasErrors('email');
    }
}
