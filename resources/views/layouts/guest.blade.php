@extends('layouts.base')
@section('body')
<header class="site-head"><div class="wrap flex items-center justify-between gap-4">
    <x-brand/>
    <nav class="site-nav"><a href="/#overview">Tổng quan</a><a href="/#steps">Cách sử dụng</a><a href="/#faq">Hỏi đáp</a><a href="/pricing">Bảng giá</a><a href="/help">Trợ giúp</a></nav>
    <div class="flex items-center gap-5">
        @auth
            <a class="btn" href="{{ route('dashboard') }}">Vào ứng dụng <i data-lucide="arrow-right"></i></a>
        @else
            @if(!request()->routeIs('login'))<a class="login-link" href="{{ route('login') }}">Đăng nhập</a>@endif
            @if(!request()->routeIs('register'))<a class="btn" href="{{ route('register') }}">Đăng ký <i data-lucide="arrow-up-right"></i></a>@endif
        @endauth
    </div>
</div></header>
<main id="main">@yield('content')</main>
@endsection
