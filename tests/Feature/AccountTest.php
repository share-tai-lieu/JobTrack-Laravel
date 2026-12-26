<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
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

    public function test_public_information_and_password_recovery(): void
    {
        foreach (['help', 'pricing', 'privacy', 'terms', 'forgot-password'] as $path) {
            $this->get('/'.$path)->assertOk();
        }
        Notification::fake();
        $owner = User::factory()->create()->refresh();
        $this->post('/forgot-password', ['email' => $owner->email])->assertSessionHas('status');
        $notification = Notification::sent($owner, ResetPassword::class)->sole();
        $data = ['email' => $owner->email, 'token' => $notification->token,
            'password' => 'newPassword!', 'password_confirmation' => 'newPassword!'];
        $this->get('/reset-password/'.$data['token'])->assertOk();
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_profile_updates_exclude_role_and_require_the_current_password_for_changes(): void
    {
        $user = User::factory()->create()->refresh();
        $this->actingAs($user)->patch('/account', ['name' => 'An', 'timezone' => 'Asia/Bangkok', 'role' => 'admin'])->assertSessionDoesntHaveErrors();
        $this->assertSame('Asia/Bangkok', $user->refresh()->timezone);
        $this->assertSame('candidate', $user->role);
        $password = ['password' => 'newPassword!', 'password_confirmation' => 'newPassword!'];
        $this->put('/account/password', $password)->assertSessionHasErrors('current_password');
        $this->put('/account/password', $password + ['current_password' => 'password'])->assertSessionDoesntHaveErrors();
        $this->assertTrue(Hash::check('newPassword!', $user->refresh()->password));
    }

    public function test_verified_export_is_private_and_expires(): void
    {
        $owner = User::factory()->unverified()->create()->refresh();
        $other = User::factory()->create()->refresh();
        $this->actingAs($owner)->get('/account')->assertOk();
        $data = ['kind' => 'export', 'current_password' => 'password', 'confirm' => 1];
        $this->post('/data-requests', $data)->assertRedirect('/verify-email');
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinute(), ['id' => $owner->id, 'hash' => sha1($owner->email)]);
        $this->get($url)->assertRedirect('/account');
        $this->post('/data-requests', $data)->assertSessionDoesntHaveErrors();
        $id = DB::table('data_requests')->sole()->id;
        $path = '/data-requests/'.$id.'/download';
        $this->get('/data-requests')->assertOk()->assertSee('Tải tệp JSON');
        $this->get($path)->assertOk()->assertJsonPath('profile.email', $owner->email)->assertDontSee('password')->assertDontSee($other->email);
        $this->actingAs($other)->get($path)->assertNotFound();
        $this->travel(16)->minutes();
        $this->actingAs($owner)->get($path)->assertNotFound();
    }

    public function test_deletion_requires_confirmation_and_an_admin_decision(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->get('/admin/data-requests')->assertForbidden();
        $data = ['kind' => 'delete', 'current_password' => 'password'];
        $this->post('/data-requests', $data)->assertSessionHasErrors('confirm');
        $this->post('/data-requests', $data + ['confirm' => 1])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame('pending_deletion', $owner->refresh()->status);
        $this->actingAs(User::factory()->create(['role' => 'admin'])->refresh())->get('/admin/data-requests')->assertOk();
        $id = DB::table('data_requests')->sole()->id;
        $this->patch('/admin/data-requests/'.$id, ['decision' => 'completed', 'reason' => 'Confirmed'])->assertSessionDoesntHaveErrors();
        $this->assertSoftDeleted($owner);
        $this->assertDatabaseMissing('users', ['email' => $owner->email]);
    }
}
