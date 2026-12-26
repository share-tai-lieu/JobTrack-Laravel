<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $request->user()->forceFill($request->validate([
            'name' => 'required|string|max:100',
            'timezone' => 'required|string|timezone',
        ]))->save();

        return back()->with('ok', 'Thông tin tài khoản đã được cập nhật.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => User::passwordRules(),
        ]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $request->user()->id)->delete();
        DB::table('password_reset_tokens')->where('email', $request->user()->email)->delete();
        $request->session()->regenerate();

        return back()->with('ok', 'Mật khẩu đã được đổi.');
    }
}
