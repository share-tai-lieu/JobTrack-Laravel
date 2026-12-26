<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DataRequestController extends Controller
{
    private const PERSONAL = ['chat_messages', 'ai_usage_events', 'resume_optimizations', 'analytics_goals',
        'application_resume_links', 'resume_versions', 'resumes', 'application_events', 'applications'];

    public function index(Request $request)
    {
        $requests = DB::table('data_requests')->where('user_id', $request->user()->id)
            ->latest('requested_at')->paginate(15);

        return view('account.requests', compact('requests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['kind' => 'required|in:export,delete',
            'current_password' => 'required|string|current_password', 'confirm' => 'accepted']);

        DB::transaction(function () use ($request, $data) {
            DB::select('SELECT pg_advisory_xact_lock(12, 0)');
            $owner = User::where('status', 'active')->lockForUpdate()->findOrFail($request->user()->id);
            $delete = $data['kind'] === 'delete';
            if ($delete && $owner->role === 'admin') {
                throw ValidationException::withMessages(['kind' => 'Hãy bàn giao quyền quản trị và chuyển về vai trò ứng viên trước khi xóa.']);
            }
            DB::table('data_requests')->insert([
                'id' => Str::uuid(), 'user_id' => $owner->id, 'kind' => $data['kind'],
                'status' => $delete ? 'pending' : 'completed', 'requested_at' => now(),
                'resolved_at' => $delete ? null : now(), 'expires_at' => $delete ? null : now()->addMinutes(15),
            ]);
            if ($delete) {
                $owner->forceFill(['status' => 'pending_deletion', 'remember_token' => null])->save();
                DB::table('sessions')->where('user_id', $owner->id)->delete();
                DB::table('password_reset_tokens')->where('email', $owner->email)->delete();
            }
        });

        if ($data['kind'] === 'delete') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('status', 'Tài khoản đã khóa để chờ quản trị viên duyệt yêu cầu xóa.');
        }

        return to_route('data.index')->with('ok', 'Bạn có thể tải dữ liệu trong 15 phút.');
    }

    public function download(Request $request, string $id)
    {
        $owner = $request->user();
        abort_unless(DB::table('data_requests')->where(['id' => $id, 'user_id' => $owner->id, 'kind' => 'export', 'status' => 'completed'])
            ->where('expires_at', '>', now())->exists(), 404);

        $data = ['profile' => $owner->only(['name', 'email', 'timezone', 'created_at'])];
        foreach (self::PERSONAL as $table) {
            $data[$table] = DB::table($table)->where('user_id', $owner->id)->get()
                ->map(fn ($row) => collect($row)->except(['request_key', 'event_key']));
        }
        $data['interviews'] = DB::table('interviews')->whereIn('application_id', $data['applications']->pluck('id'))->get();
        $data['orders'] = DB::table('payment_orders')->where('user_id', $owner->id)
            ->get(['id', 'amount', 'currency', 'status', 'plan', 'duration_days', 'created_at', 'completed_at']);

        return response()->json($data, 200, ['Content-Disposition' => 'attachment; filename="jobtrack.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function admin()
    {
        $requests = DB::table('data_requests')->latest('requested_at')->paginate(20);

        return view('account.requests', ['requests' => $requests, 'admin' => true]);
    }

    public function resolve(Request $request, string $id)
    {
        $data = $request->validate(['decision' => 'required|in:completed,rejected', 'reason' => 'required|string|max:400']);
        DB::transaction(function () use ($id, $data, $request) {
            DB::select('SELECT pg_advisory_xact_lock(12, 0)');
            $actor = User::where(['role' => 'admin', 'status' => 'active'])->findOrFail($request->user()->id);
            $record = DB::table('data_requests')->where(['id' => $id, 'kind' => 'delete', 'status' => 'pending'])->lockForUpdate()->firstOrFail();
            $owner = User::where(['role' => 'candidate', 'status' => 'pending_deletion'])->lockForUpdate()->findOrFail($record->user_id);
            if ($data['decision'] === 'completed') {
                DB::table('interviews')->whereIn('application_id', DB::table('applications')->where('user_id', $owner->id)->select('id'))->delete();
                foreach ([...self::PERSONAL, 'oauth_identities', 'request_receipts', 'sessions'] as $table) {
                    DB::table($table)->where('user_id', $owner->id)->delete();
                }
                $owner->forceFill(['name' => 'Đã xóa', 'email' => $owner->id.'@deleted.invalid', 'email_verified_at' => null,
                    'password' => Str::random(64), 'timezone' => 'UTC', 'status' => 'deleted', 'remember_token' => null])->save();
                $owner->delete();
            } else {
                $owner->forceFill(['status' => 'active'])->save();
            }
            DB::table('data_requests')->where('id', $id)->update(['status' => $data['decision'], 'resolved_at' => now(),
                'handled_by' => $actor->id, 'reason' => $data['reason']]);
        });

        return back()->with('ok', 'Đã xử lý yêu cầu.');
    }
}
