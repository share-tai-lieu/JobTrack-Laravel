<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\MembershipEvent;
use App\Models\PaymentOrder;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DemoBilling
{
    public function create(User $user, string $key): PaymentOrder
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return DB::transaction(function () use ($user, $key) {
            $owner = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($owner->status === 'active' && $owner->email_verified_at, 403);

            return PaymentOrder::firstOrCreate(['user_id' => $owner->id, 'request_key' => $key], [
                'provider' => 'demo', 'transfer_code' => 'JT'.Str::upper(Str::random(12)),
                'amount' => config('commerce.amount'), 'duration_days' => config('commerce.days'),
                'pricing_version' => config('commerce.version'), 'created_at' => now(), 'expires_at' => now()->addMinutes(30),
            ])->refresh();
        });
    }

    // This adapter only accepts local test fixtures. It is never a public provider callback.
    public function receive(string $code, string $key, ?string $transaction, int $amount, string $currency): PaymentWebhookEvent
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return DB::transaction(function () use ($code, $key, $transaction, $amount, $currency) {
            // Serialize identical notifications even if they point at different orders.
            DB::select('SELECT pg_advisory_xact_lock(10, hashtext(?))', [$key]);
            $existing = PaymentWebhookEvent::where(['provider' => 'demo', 'event_key' => $key])->first();
            if ($existing) {
                return $existing;
            }
            $order = PaymentOrder::where(['provider' => 'demo', 'transfer_code' => $code])->lockForUpdate()->first();
            $event = PaymentWebhookEvent::create([
                'provider' => 'demo', 'event_key' => $key, 'transaction_ref' => $transaction, 'order_ref' => $code,
                'order_id' => $order?->id, 'amount' => $amount, 'currency' => $currency, 'received_at' => now(), 'result' => 'review',
            ]);
            if ($order) {
                $this->process($order, $event);
            }
            $event->processed_at = now();
            $event->save();

            return $event;
        }, 3);
    }

    public function review(User $actor, string $orderId, string $eventId, string $decision, string $reason): void
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        DB::transaction(function () use ($actor, $orderId, $eventId, $decision, $reason) {
            $order = PaymentOrder::where('provider', 'demo')->lockForUpdate()->findOrFail($orderId);
            abort_unless(User::whereKey($actor->id)->where('role', 'admin')->where('status', 'active')->lockForUpdate()->first(), 403);
            $event = $order->events()->where('result', 'review')->whereNull('reviewed_at')->lockForUpdate()->findOrFail($eventId);
            if ($decision === 'approve') {
                $this->process($order, $event, true);
                if ($event->result !== 'granted') {
                    throw ValidationException::withMessages(['decision' => 'Không thể cấp quyền. Kiểm tra mã giao dịch, số tiền, loại tiền và trạng thái đơn.']);
                }
            } else {
                $event->result = 'rejected';
                if ($order->status === 'review' && ! $order->events()->where('result', 'review')->where('id', '!=', $event->id)->exists()) {
                    $order->update(['status' => 'cancelled']);
                }
            }
            $event->update(['reviewed_by' => $actor->id, 'reviewed_at' => now(), 'resolution' => $reason]);
        }, 3);
    }

    private function process(PaymentOrder $order, PaymentWebhookEvent $event, bool $approved = false): void
    {
        $user = User::lockForUpdate()->find($order->user_id);
        DB::select('SELECT pg_advisory_xact_lock(11, hashtext(?))', [$event->transaction_ref ?? '']);
        $prior = MembershipEvent::where(['kind' => 'grant', 'provider' => 'demo', 'transaction_ref' => $event->transaction_ref])->first();
        if ($prior && $prior->order_id === $order->id) {
            $event->result = 'duplicate';

            return;
        }
        if ($order->status === 'completed') {
            return;
        }
        if ($prior || blank($event->transaction_ref) || $user?->status !== 'active'
            || $order->amount !== $event->amount || $order->currency !== $event->currency
            || ($approved ? $order->status !== 'review' : $order->effectiveStatus() !== 'pending')) {
            $order->update(['status' => 'review']);

            return;
        }
        $now = now('UTC');
        $membership = Membership::firstOrNew(['user_id' => $user->id]);
        $old = $membership->pro_expires_at;
        $start = $membership->tier === 'pro' && $old?->gt($now) ? $old : $now;
        $expiry = $start->copy()->utc()->addDays($order->duration_days);
        MembershipEvent::create(['user_id' => $user->id, 'order_id' => $order->id, 'kind' => 'grant', 'provider' => 'demo',
            'transaction_ref' => $event->transaction_ref, 'previous_expiry' => $old, 'new_expiry' => $expiry, 'created_at' => $now]);
        $membership->fill(['tier' => 'pro', 'pro_expires_at' => $expiry, 'updated_at' => $now])->save();
        $order->update(['status' => 'completed', 'completed_at' => $now]);
        $event->result = 'granted';
    }
}
