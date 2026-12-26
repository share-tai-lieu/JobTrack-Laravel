@extends('layouts.base')
@section('body')
@php
    $owner = auth()->user();
    $initials = Str::of($owner->name)->squish()->explode(' ')->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $nav = [
        ['dashboard','layout-dashboard','Tổng quan',request()->routeIs('dashboard'),null],
        ['applications.index','briefcase-business','Ứng tuyển',request()->routeIs('applications.*') && !request()->routeIs('applications.trash'),$applicationCount],
        ['calendar','calendar-days','Lịch phỏng vấn',request()->routeIs('calendar','interviews.*'),$interviewCount],
        ['resumes.index','file-text','Kho CV',request()->routeIs('resumes.*','versions.*'),null],
        ['analytics','trending-up','Phân tích',request()->routeIs('analytics'),null],
    ];
@endphp
<div class="workspace">
    <div class="jt-side">
        <div class="jt-brand-row">
            <x-brand/>
            <button type="button" class="jt-toggle" aria-controls="jt-links" aria-expanded="true" aria-label="Thu gọn menu">
                <i data-lucide="panel-left"></i>
            </button>
        </div>
        <div id="jt-links">
            <nav aria-label="Điều hướng chính">
                @foreach($nav as [$name,$icon,$label,$active,$count])
                    <a class="jt-nav-item" href="{{ route($name) }}" aria-label="{{ $label }}" title="{{ $label }}" @if($active) aria-current="page" @endif>
                        <i data-lucide="{{ $icon }}"></i><span>{{ $label }}</span>
                        @if($count !== null)<small>{{ $count }}</small>@endif
                    </a>
                @endforeach
                <button type="button" class="jt-nav-item" data-panel="jt-tools" aria-label="Công cụ" title="Công cụ" @if(request()->routeIs('jobs.*')) aria-current="true" @endif>
                    <i data-lucide="wrench"></i><span>Công cụ</span>
                </button>
            </nav>
            <a class="jt-nav-item jt-trash" href="{{ route('applications.trash') }}" aria-label="Thùng rác" title="Thùng rác" @if(request()->routeIs('applications.trash')) aria-current="page" @endif>
                <i data-lucide="trash-2"></i><span>Thùng rác</span>
            </a>
            <div class="jt-account">
                <button type="button" data-panel="jt-profile" title="Cài đặt" aria-label="Cài đặt"><b>{{ $initials }}</b><span>Cài đặt</span></button>
            </div>
        </div>
    </div>
    <main id="main" class="jt-main">
        @if(session('ok'))<div role="status" class="notice"><i data-lucide="circle-check"></i>{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="alert" role="alert">{{ $errors->first() }} @if(session('duplicate'))<a class="link" href="{{ route('applications.show',session('duplicate')) }}">Mở hồ sơ trùng</a>@endif</div>@endif
        @if(!request()->routeIs('dashboard') && !View::hasSection('customHeader'))
            <div class="page-title">
                <div>@yield('back')<h1>@yield('title')</h1><p class="muted">@yield('subtitle')</p></div>
                <div class="actions">@yield('actions')</div>
            </div>
        @endif
        @yield('content')
    </main>
    <button type="button" class="jt-ask" data-panel="jt-answers" aria-label="Hỏi AI"><i data-lucide="message-circle"></i><span>Hỏi AI</span></button>
    <dialog class="jt-panel" id="jt-tools" aria-labelledby="jt-tools-title">
        <header><h2 id="jt-tools-title">Công cụ</h2><button type="button" aria-label="Đóng" data-close-panel><i data-lucide="x"></i></button></header>
        <a href="{{ route('jobs.index') }}"><i data-lucide="globe"></i>Nhập từ link · JD thực tế</a>
        <a href="{{ route('jobs.compare') }}"><i data-lucide="file-text"></i>Đối chiếu CV &amp; JD</a>
    </dialog>
    <dialog class="jt-panel" id="jt-profile" aria-labelledby="jt-profile-title">
        <header><h2 id="jt-profile-title">Cài đặt tài khoản</h2><button type="button" aria-label="Đóng" data-close-panel><i data-lucide="x"></i></button></header>
        <strong>{{ $owner->name }}</strong>
        <p>{{ $owner->email }}<br>Múi giờ · {{ $owner->timezone }}</p>
        <form action="{{ route('logout') }}" method="post">@csrf<button class="btn ghost"><i data-lucide="log-out"></i>Đăng xuất</button></form>
    </dialog>
    <dialog class="jt-panel" id="jt-answers" aria-labelledby="jt-answers-title">
        <header><h2 id="jt-answers-title">Hỏi nhanh dữ liệu</h2><button type="button" aria-label="Đóng" data-close-panel><i data-lucide="x"></i></button></header>
        <p>AI chưa kết nối. Chọn một câu hỏi để xem số liệu từ tài khoản của bạn.</p>
        <a href="{{ route('calendar') }}"><i data-lucide="calendar-days"></i>Tôi còn bao nhiêu lịch phỏng vấn?<b>{{ $interviewCount }}</b></a>
        <a href="{{ route('applications.index') }}"><i data-lucide="briefcase-business"></i>Tôi đang theo dõi bao nhiêu hồ sơ?<b>{{ $applicationCount }}</b></a>
        <a href="{{ route('analytics') }}"><i data-lucide="trending-up"></i>Nguồn nào có nhiều hồ sơ vào phỏng vấn?</a>
    </dialog>
</div>
@endsection
