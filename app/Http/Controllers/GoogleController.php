<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function start(Request $request)
    {
        abort_unless(config('services.google.enabled'), 404);
        $request->session()->forget('link_google');
        if ($request->isMethod('post')) {
            $request->validate(['current_password' => 'required|current_password']);
            $request->session()->put('link_google', [$request->user()->id, time() + 300]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        abort_unless(config('services.google.enabled'), 404);
        [$link,$expiry] = $request->session()->pull('link_google', [null, 0]);
        $failure = fn () => to_route($request->user() ? 'account.edit' : 'login')->withErrors(['email' => 'Không thể kết nối Google. Nếu đã có tài khoản, hãy đăng nhập và liên kết trong Cài đặt.']);
        if ($link !== $request->user()?->id || ($link && $expiry < time())) {
            return $failure();
        }
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Exception) {
            return $failure();
        }
        $email = mb_strtolower(trim((string) $google->getEmail()));
        if (! $google->getId() || ($google->getRaw()['email_verified'] ?? false) !== true || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $failure();
        }
        try {
            $owner = DB::transaction(function () use ($google, $email, $link) {
                $key = ['provider' => 'google', 'subject' => $google->getId()];
                $identity = DB::table('oauth_identities')->where($key)->lockForUpdate()->first();
                if ($identity) {
                    if ($link && $link !== $identity->user_id) {
                        return null;
                    }
                    DB::table('oauth_identities')->where($key)->update(['last_login_at' => now()]);

                    return User::where('status', 'active')->find($identity->user_id);
                }
                if ($link) {
                    $owner = User::where(['email' => $email, 'status' => 'active'])->lockForUpdate()->find($link);
                    if (! $owner) {
                        return null;
                    }
                } else {
                    if (User::withTrashed()->where('email', $email)->exists()) {
                        return null;
                    }
                    $owner = User::create(['email' => $email, 'name' => mb_substr($google->getName() ?: $email, 0, 100), 'password' => Str::random(48)]);
                }
                $owner->markEmailAsVerified();
                DB::table('oauth_identities')->insert([...$key, 'id' => Str::uuid(), 'user_id' => $owner->id, 'last_login_at' => now()]);

                return $owner;
            });
        } catch (UniqueConstraintViolationException) {
            return $failure();
        }
        if (! $owner) {
            return $failure();
        }
        Auth::login($owner);
        $request->session()->regenerate();

        return to_route($link ? 'account.edit' : 'dashboard')->with('ok', 'Đã kết nối Google.');
    }
}
