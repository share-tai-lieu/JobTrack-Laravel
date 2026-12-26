@extends('layouts.app')
@section('title', 'Cài đặt tài khoản')
@section('subtitle', 'Thông tin đăng nhập và bảo mật tài khoản của bạn.')
@section('content')
<div class="grid grid-cols-2 items-start gap-6">
    <section class="card flow">
        <h2>Thông tin tài khoản</h2>
        @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
        <p>{{ $user->email }}</p>
        <p>Email {{ $user->hasVerifiedEmail() ? 'đã xác minh' : 'chưa xác minh' }}.</p>
        @unless($user->hasVerifiedEmail())
            @if(config('mail.default')==='log')<p class="muted">Bản chạy cục bộ chỉ ghi thư vào nhật ký. Hệ thống chưa kết nối hộp thư thật.</p>@endif
            <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn">Gửi lại liên kết xác minh</button></form>
        @endunless
        <form method="post" class="flow" action="{{ route('account.update') }}">
            @csrf @method('patch')
            <x-field name="name" label="Họ và tên" :value="$user->name" maxlength="100" required />
            <x-field name="timezone" label="Múi giờ hiển thị" :value="$user->timezone" :options="collect(DateTimeZone::listIdentifiers())->mapWithKeys(fn($tz)=>[$tz=>$tz])" required />
            <button class="btn">Lưu thay đổi</button>
        </form>
        <a class="link" href="{{ route('data.index') }}">Xuất dữ liệu hoặc yêu cầu xóa tài khoản</a>
    </section>
    <section class="card flow">
        @if(config('services.google.enabled'))
            <form class="flow" method="post" action="{{ route('google.link') }}">@csrf
                <label class="field">Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button class="btn ghost">Liên kết Google cùng địa chỉ email</button>
            </form>
        @endif
        <h2>Đổi mật khẩu</h2>
        <form class="flow" method="post" action="{{ route('account.password') }}">
            @csrf @method('put')
            <x-field name="current_password" label="Mật khẩu hiện tại" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Mật khẩu mới" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Nhập lại mật khẩu mới" type="password" autocomplete="new-password" required />
            <button class="btn">Cập nhật mật khẩu</button>
        </form>
    </section>
</div>
@endsection
