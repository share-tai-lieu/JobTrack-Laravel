<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Mật khẩu có ký tự không hợp lệ hoặc vượt quá 72 byte.');
                }
            }],
        ]);
        try {
            $user = DB::transaction(fn () => User::create($data));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký. Vui lòng đăng nhập.']);
        }
        Auth::login($user->refresh());
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|string|email|max:254', 'password' => 'required|string']);
        $data['email'] = mb_strtolower($data['email']);
        if (! Auth::attempt([...$data, 'status' => 'active'])) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng, hoặc tài khoản chưa hoạt động.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
