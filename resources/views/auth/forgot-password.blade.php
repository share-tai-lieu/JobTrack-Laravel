@extends('layouts.guest')
@section('title', 'Đặt lại mật khẩu')
@section('content')
<section class="auth-wrap"><form class="card auth-card flow" method="post" action="{{ route('password.email') }}">
    @csrf
    <div><h1>Đặt lại mật khẩu</h1><p class="muted">Nhập email tài khoản. Nếu email đã đăng ký, chúng tôi sẽ gửi liên kết đặt lại.</p></div>
    @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
    @if(config('mail.default')==='log')<p class="muted">Bản chạy cục bộ chỉ ghi thư vào nhật ký. Hệ thống chưa kết nối hộp thư thật.</p>@endif
    <x-field name="email" label="Email" type="email" autocomplete="email" required />
    <button class="btn large">Gửi liên kết đặt lại</button>
    <a class="link text-center" href="{{ route('login') }}">Quay lại đăng nhập</a>
</form></section>
@endsection
