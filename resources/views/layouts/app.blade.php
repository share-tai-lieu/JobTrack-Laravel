@extends('layouts.base')
@section('body')
<div class="workspace">
    <aside>
        <x-brand/>
        <nav>
            @foreach([['dashboard','layout-dashboard','Tổng quan'],['applications.index','briefcase-business','Hồ sơ ứng tuyển'],['calendar','calendar-days','Lịch phỏng vấn'],['resumes.index','files','Kho CV'],['analytics','chart-no-axes-combined','Phân tích']] as [$name,$icon,$label])
                @php($active=request()->routeIs(match($name){'applications.index'=>'applications.*','calendar'=>'interviews.*','resumes.index'=>'resumes.*',default=>$name}) || request()->routeIs($name) || ($name==='resumes.index'&&request()->routeIs('versions.*')))
                <a href="{{ route($name) }}" @if($active)aria-current="page"@endif><i data-lucide="{{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="user">
            <span>{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
            <div><b>{{ auth()->user()->name }}</b><small>Gói miễn phí</small></div>
            <form action="{{ route('logout') }}" method="post">@csrf<button class="icon" title="Đăng xuất" aria-label="Đăng xuất"><i data-lucide="log-out"></i></button></form>
        </div>
    </aside>
    <main id="main">
        @if(session('ok'))<div role="status" class="notice"><i data-lucide="circle-check"></i>{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="alert" role="alert">{{ $errors->first() }} @if(session('duplicate'))<a class="link" href="{{ route('applications.show',session('duplicate')) }}">Mở hồ sơ trùng</a>@endif</div>@endif
        <div class="page-title">
            <div>@yield('back')<h1>@yield('title')</h1><p class="muted">@yield('subtitle')</p></div>
            <div class="actions">@yield('actions')</div>
        </div>
        @yield('content')
    </main>
</div>
@endsection
