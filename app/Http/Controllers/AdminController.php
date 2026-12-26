<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\PaymentOrder;
use App\Models\PaymentWebhookEvent;
use App\Models\RoleAudit;
use App\Models\User;
use App\Services\DemoBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'counts' => [
                'Tài khoản hoạt động' => User::where('status', 'active')->count(),
                'Gói Pro còn hạn' => Membership::where('tier', 'pro')->where('pro_expires_at', '>', now())->count(),
                'Đơn hoàn tất' => PaymentOrder::where('status', 'completed')->count(),
                'Thông báo cần đối soát' => PaymentWebhookEvent::where('result', 'review')->count(),
            ],
        ]);
    }

    public function users(Request $request)
    {
        $email = $request->validate(['email' => 'nullable|string|max:254'])['email'] ?? null;
        $users = User::select('id', 'name', 'email', 'role', 'status')->when($email, fn ($query) => $query->where('email', mb_strtolower($email)))
            ->orderBy('email')->paginate(20)->withQueryString();

        return view('admin.index', compact('users'));
    }

    public function orders(Request $request)
    {
        $code = $request->validate(['code' => 'nullable|string|max:100'])['code'] ?? null;
        $orders = PaymentOrder::with(['user:id,email', 'events' => fn ($query) => $query->latest('received_at')])
            ->when($code, fn ($q) => $q->where('transfer_code', strtoupper($code)))->latest()->orderByDesc('id')->paginate(20)->withQueryString();
        $memberships = Membership::whereIn('user_id', $orders->pluck('user_id'))->get()->keyBy('user_id');
        $unmatched = PaymentWebhookEvent::whereNull('order_id')->when($code, fn ($q) => $q->where('order_ref', strtoupper($code)))
            ->latest('received_at')->paginate(10, ['*'], 'events')->withQueryString();

        return view('admin.index', compact('orders', 'memberships', 'unmatched'));
    }

    public function audits()
    {
        $audits = RoleAudit::latest()->orderByDesc('id')->paginate(20);
        $emails = User::whereIn('id', $audits->pluck('target_id')->merge($audits->pluck('actor_id')))->pluck('email', 'id');

        return view('admin.index', compact('audits', 'emails'));
    }

    public function update(Request $request, string $user, string $field)
    {
        $input = $request->validate([
            $field => $field === 'role' ? 'required|in:admin,candidate' : 'required|in:active,suspended',
            'reason' => 'required|string|max:500',
        ]);
        DB::transaction(function () use ($request, $input, $user, $field) {
            // Serialize privilege changes and re-check the actor inside the transaction.
            DB::select('SELECT pg_advisory_xact_lock(12, 0)');
            $actor = User::where('role', 'admin')->where('status', 'active')->lockForUpdate()->find($request->user()->id);
            abort_unless($actor && $actor->id !== strtolower($user), 403);
            $target = User::whereIn('status', ['active', 'suspended'])->lockForUpdate()->findOrFail($user);
            if ($input[$field] === $target->$field) {
                return;
            }
            $oldRole = $target->role;
            $oldStatus = $target->status;
            $target->$field = $input[$field];
            $target->remember_token = null;
            $target->save();
            DB::table('sessions')->where('user_id', $user)->delete();
            RoleAudit::create(['actor_id' => $actor->id, 'target_id' => $user, 'action' => $field,
                'old_role' => $oldRole, 'new_role' => $target->role, 'old_status' => $oldStatus, 'new_status' => $target->status,
                'reason' => $input['reason'], 'created_at' => now()]);
        });

        return back()->with('ok', 'Đã cập nhật tài khoản.');
    }

    public function review(Request $request, string $order, DemoBilling $billing)
    {
        $data = $request->validate(['event' => 'required|uuid', 'decision' => 'required|in:approve,reject', 'reason' => 'required|string|max:500']);
        $billing->review($request->user(), $order, $data['event'], $data['decision'], $data['reason']);

        return back()->with('ok', 'Đã ghi nhận kết quả đối soát.');
    }
}
