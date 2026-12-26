<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\DemoBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_are_verified_private_idempotent_and_expire(): void
    {
        $this->travelTo(now()->startOfSecond());
        $owner = User::factory()->create()->refresh();
        $other = User::factory()->unverified()->create()->refresh();
        $payload = ['request_key' => (string) Str::uuid(), 'amount' => 1];
        $this->actingAs($other)->post('/orders', $payload)->assertRedirect(route('verification.notice'));
        $this->actingAs($owner)->get('/orders')->assertOk();
        $this->post('/orders', $payload)->assertRedirect();
        $this->post('/orders', $payload)->assertRedirect();
        $order = PaymentOrder::sole();
        $this->assertSame(config('commerce.amount'), $order->amount);
        $this->get("/orders/$order->id")->assertOk()->assertSee($order->transfer_code);
        $this->actingAs($other)->get("/orders/$order->id")->assertNotFound();
        $this->actingAs($owner)->post("/orders/$order->id/simulate", ['scenario' => 'valid'])->assertRedirect();
        $billing = app(DemoBilling::class);
        $billing->receive($order->transfer_code, 'another', 'demo-'.$order->id, $order->amount, 'VND');
        $this->assertDatabaseCount('membership_events', 1);
        $second = $billing->create($owner, (string) Str::uuid());
        $billing->receive($second->transfer_code, 'second', 'second', $second->amount, 'VND');
        $billing->receive($second->transfer_code, 'second', 'second', $second->amount, 'VND');
        $this->assertDatabaseCount('membership_events', 2);
        $this->assertTrue(Membership::isProFor($owner->id));
        $this->assertTrue(Membership::sole()->pro_expires_at->equalTo(now()->addDays(2 * config('commerce.days'))));
        $this->travel(61)->days();
        $this->assertFalse(Membership::isProFor($owner->id));
    }

    public function test_late_payment_is_reviewed_and_incorrect_amount_cannot_grant_pro(): void
    {
        $owner = User::factory()->create()->refresh();
        $admin = User::factory()->create(['role' => 'admin'])->refresh();
        $billing = app(DemoBilling::class);
        $order = $billing->create($owner, (string) Str::uuid());
        $this->actingAs($owner)->post("/orders/$order->id/cancel")->assertRedirect();
        $event = $billing->receive($order->transfer_code, 'late', 'late', $order->amount, 'VND');
        $this->assertSame('review', $order->refresh()->status);
        $this->assertDatabaseCount('membership_events', 0);
        $input = ['reason' => 'Đã kiểm tra', 'decision' => 'approve', 'event' => $event->id];
        $this->post("/admin/orders/$order->id/review", $input)->assertForbidden();
        $this->actingAs($admin)->get('/admin/orders?code='.$order->transfer_code)->assertOk()->assertSee($order->transfer_code);
        $this->post("/admin/orders/$order->id/review", $input)->assertSessionHasNoErrors();
        $this->assertSame('granted', $event->refresh()->result);
        $second = $billing->create($owner, (string) Str::uuid());
        $bad = $billing->receive($second->transfer_code, 'wrong', 'wrong', 1, 'VND');
        $input['event'] = $bad->id;
        $this->post("/admin/orders/$second->id/review", $input)->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('membership_events', 1);
    }

    public function test_failed_grant_rolls_back_notification_and_can_be_retried(): void
    {
        $owner = User::factory()->create()->refresh();
        $billing = app(DemoBilling::class);
        $order = $billing->create($owner, (string) Str::uuid());
        $args = [$order->transfer_code, 'retry', 'retry', $order->amount, 'VND'];
        $failOnce = true;
        Membership::saving(function () use (&$failOnce) {
            if ($failOnce) {
                $failOnce = false;
                throw new \RuntimeException('Fixture write failure');
            }
        });
        try {
            $billing->receive(...$args);
            $this->fail('Expected fixture failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Fixture write failure', $exception->getMessage());
        }
        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseCount('membership_events', 0);
        $this->assertDatabaseCount('payment_webhook_events', 0);
        $this->assertFalse(Membership::isProFor($owner->id));
        $this->assertSame('granted', $billing->receive(...$args)->result);
        $this->assertDatabaseCount('membership_events', 1);
    }

    public function test_admin_changes_are_authorized_and_audited(): void
    {
        $admin = User::factory()->create(['role' => 'admin'])->refresh();
        $user = User::factory()->create()->refresh();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk()->assertSee($user->email);
        $this->patch("/admin/users/$admin->id/status", ['status' => 'suspended', 'reason' => 'Test'])->assertForbidden();
        $this->patch("/admin/users/$user->id/role", ['role' => 'admin'])->assertSessionHasErrors('reason');
        $this->patch("/admin/users/$user->id/role", ['role' => 'admin', 'reason' => 'Hỗ trợ'])->assertSessionHasNoErrors();
        $this->assertSame('admin', $user->refresh()->role);
        $this->patch("/admin/users/$user->id/status", ['status' => 'suspended', 'reason' => 'Tạm khóa'])->assertSessionHasNoErrors();
        $this->assertSame('suspended', $user->refresh()->status);
        $this->assertDatabaseCount('role_audits', 2);
        $this->get('/admin/audits')->assertOk()->assertSee('Tạm khóa');
    }
}
