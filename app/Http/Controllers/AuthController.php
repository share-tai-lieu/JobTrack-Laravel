<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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
            'password' => User::passwordRules(),
        ]);
        try {
            $user = DB::transaction(fn () => User::create($data));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký. Vui lòng đăng nhập.']);
        }
        Auth::login($user->refresh());
        $request->session()->regenerate();
        $this->sendVerification($user);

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

    private function sendVerification(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface) {
            session()->flash('ok', 'Dịch vụ email đang gián đoạn. Hãy gửi lại liên kết trong Cài đặt tài khoản.');
        }
    }

    public function resend(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $this->sendVerification($request->user());
        }

        return back()->with('status', 'Nếu email chưa xác minh, hãy kiểm tra hộp thư để mở liên kết mới.');
    }

    public function verify(EmailVerificationRequest $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();
        }

        return to_route('account.edit')->with('ok', 'Email của bạn đã được xác minh.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = mb_strtolower(trim($request->string('email')->toString()));
        try {
            Password::sendResetLink(['email' => $email, 'status' => 'active']);
        } catch (TransportExceptionInterface) {
            // Return the same response even during a mail outage.
        }

        return back()->with('status', 'Nếu email này có tài khoản, liên kết đặt lại mật khẩu sẽ được gửi.');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'], 'email' => ['required', 'email', 'max:254'],
            'password' => User::passwordRules(),
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));
        $status = Password::reset($data + ['status' => 'active'], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? to_route('login')->with('status', 'Mật khẩu đã được cập nhật. Hãy đăng nhập lại.')
            : back()->withErrors(['email' => 'Liên kết không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu liên kết mới.']);
    }
}
