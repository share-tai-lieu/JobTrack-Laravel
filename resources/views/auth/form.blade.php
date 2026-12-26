@extends('layouts.guest')
@section('title',$register?'Đăng ký':'Đăng nhập')
@section('content')
<section class="auth-wrap">
    <form class="card auth-card flow" method="post" action="{{ route($register?'register':'login') }}">
        @csrf
        @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
        <div><h1>{{ $register?'Tạo tài khoản':'Chào mừng trở lại' }}</h1>
        <p class="muted">{{ $register?'Bắt đầu theo dõi cơ hội đầu tiên của bạn.':'Đăng nhập để tiếp tục theo dõi ứng tuyển.' }}</p></div>
        @if($register)<x-field name="name" label="Họ và tên" autocomplete="name" maxlength="100" required/>@endif
        <x-field name="email" label="Email" type="email" autocomplete="email" required/>
        <x-field name="password" label="Mật khẩu" type="password" :autocomplete="$register?'new-password':'current-password'" :hint="$register?'Tối thiểu 8 ký tự và tối đa 72 byte.':null" required/>
        @if($register)<x-field name="password_confirmation" label="Xác nhận mật khẩu" type="password" autocomplete="new-password" required/>@endif
        <button class="btn large">{{ $register?'Tạo tài khoản':'Đăng nhập' }}<i data-lucide="arrow-right"></i></button>
        <div class="text-center">{{ $register?'Đã có tài khoản?':'Chưa có tài khoản?' }} <a class="link" href="{{ route($register?'login':'register') }}">{{ $register?'Đăng nhập':'Đăng ký miễn phí' }}</a></div>
        @if(config('services.google.enabled'))<a class="btn ghost" href="{{ route('google.start') }}">Tiếp tục với Google</a>@endif
        @if(!$register)<div class="text-center"><a class="link" href="{{ route('password.request') }}">Quên mật khẩu?</a></div>@endif
    </form>
</section>
@endsection
