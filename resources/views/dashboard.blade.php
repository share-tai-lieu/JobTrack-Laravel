@extends('layouts.app')
@section('title','Tổng quan')
@section('subtitle'){{ now(auth()->user()->timezone)->format('d/m/Y') }} · Xin chào, {{ auth()->user()->name }}@endsection
@section('actions')
<a class="btn" href="{{ route('applications.create') }}"><i data-lucide="plus"></i>{{ $counts->sum()?'Thêm hồ sơ':'Thêm hồ sơ đầu tiên' }}</a>
@endsection
@section('content')
@if(!$counts->sum())
<div class="welcome card">
    <img src="/jobtrack.svg" alt="" width="48" height="48">
    <h2>Bắt đầu từ một công việc bạn quan tâm</h2>
    <p>Chỉ cần tên công ty và vị trí để lưu tin. Bạn có thể thêm ngày nộp, lịch hẹn và CV sau.</p>
    <a href="{{ route('applications.create') }}" class="link">Lưu công việc ngay <i data-lucide="arrow-right"></i></a>
</div>
@else
<div class="status-list">
    @foreach(\App\Models\Application::LABELS as $key=>$label)
    <a href="{{ route('applications.index',['status'=>$key]) }}" class="card"><span class="dot {{ $key }}"></span>{{ $label }}<strong>{{ $counts[$key]??0 }}</strong></a>
    @endforeach
</div>
@endif
<div class="cols">
    <div class="flow">
        <section class="card">
            <h2><i data-lucide="list-checks"></i> Cần hành động <span class="counter">{{ $actions->count() }}</span></h2>
            @forelse($actions as $row)
                <x-job :app="$row['app']" :reasons="$row['reasons']"/>
            @empty <x-empty icon="circle-check">Hôm nay bạn chưa có việc đến hạn.</x-empty> @endforelse
        </section>
        <section class="card">
            <div class="spread"><h2>Hồ sơ gần đây</h2><a class="link" href="{{ route('applications.index') }}">Xem tất cả <i data-lucide="arrow-right"></i></a></div>
            @forelse($recent as $app)<x-job :app="$app"/>@empty<x-empty>Hồ sơ mới sẽ xuất hiện ở đây.</x-empty>@endforelse
        </section>
    </div>
    <section class="card">
        <h2><i data-lucide="calendar-days"></i> Lịch sắp tới</h2>
        @forelse($next as $meeting)
            <a href="{{ route('interviews.edit',$meeting) }}" class="meeting">
                <span class="day"><b>{{ $meeting->starts_at->tz(auth()->user()->timezone)->format('d') }}</b>THG {{ $meeting->starts_at->tz(auth()->user()->timezone)->format('m') }}</span>
                <div><b>{{ $meeting->title }}</b><small>{{ $meeting->application->company }} · {{ $meeting->starts_at->tz(auth()->user()->timezone)->format('H:i') }}</small></div>
            </a>
        @empty<x-empty icon="calendar-days">Chưa có lịch phỏng vấn sắp tới.</x-empty>@endforelse
        <a href="{{ route('calendar') }}" class="btn ghost w-full">Mở lịch phỏng vấn</a>
    </section>
</div>
@endsection
