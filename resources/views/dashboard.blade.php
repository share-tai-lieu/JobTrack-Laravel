@extends('layouts.app')
@section('title','Tổng quan')
@section('content')
<div class="jt-dashboard">
    <header class="dash-heading">
        <h1>Tổng quan</h1>
        <div class="dash-actions">
            <a class="dash-button" href="{{ route('jobs.compare') }}">Đối chiếu CV</a>
            <a class="dash-button" href="{{ route('jobs.index') }}"><i data-lucide="globe" aria-hidden="true"></i>Nhập từ link</a>
            <a class="dash-button dash-primary" href="{{ route('applications.create') }}">
                <i data-lucide="plus" aria-hidden="true"></i>{{ $total ? 'Thêm hồ sơ' : 'Thêm hồ sơ đầu tiên' }}
            </a>
        </div>
    </header>
    <time class="dash-today" datetime="{{ $today->toDateString() }}">{{ ['Chủ Nhật','Thứ Hai','Thứ Ba','Thứ Tư','Thứ Năm','Thứ Sáu','Thứ Bảy'][$today->dayOfWeek] }}, {{ $today->format('j') }} tháng {{ $today->format('n') }}</time>

    <section class="dash-metrics" aria-label="Tổng quan ứng tuyển">
        <a href="{{ route('applications.index') }}"><strong>{{ $total }}</strong><span>Tổng hồ sơ</span></a>
        <a href="{{ route('calendar') }}"><strong>{{ $upcomingCount }}</strong><span>Phỏng vấn sắp tới</span></a>
        <a href="{{ route('applications.index',['metric'=>'Offer']) }}"><strong>{{ $offers }}</strong><span>Đề nghị nhận việc</span></a>
        <a href="{{ route('analytics') }}"><strong>{{ $responseRate }}</strong><span>Tỷ lệ phản hồi</span></a>
    </section>

    <div class="dash-priority">
        <section class="dash-panel dash-tasks">
            <header><h2>Việc cần làm</h2><span>{{ $tasks->count() }}</span></header>
            @forelse($tasks->take(3) as $task)
                @include('dashboard.task')
            @empty
                <div class="dash-empty">
                    <p>Không có việc cần làm.</p>
                    <a class="dash-link" href="{{ route('jobs.index') }}">Xem JD thực tế từ TopCV</a>
                </div>
            @endforelse
            @if($tasks->count() > 3)
                <details>
                    <summary class="dash-link"><span>Xem thêm {{ $tasks->count() - 3 }} việc</span><span>Thu gọn</span></summary>
                    @foreach($tasks->skip(3) as $task)
                        @include('dashboard.task')
                    @endforeach
                </details>
            @endif
        </section>

        <section class="dash-panel dash-schedule">
            <header>
                <h2><i data-lucide="calendar-days" aria-hidden="true"></i>Phỏng vấn sắp tới</h2>
                @if($next)<a class="dash-link" href="{{ route('calendar') }}">Xem tất cả</a>@endif
            </header>
            @if($next)
                @php($local = $next->starts_at->tz($today->timezone))
                <a class="dash-meeting" href="{{ route('interviews.edit',$next) }}">
                    <time datetime="{{ $local->toIso8601String() }}"><span>Tháng {{ $local->format('n') }}</span><strong>{{ $local->format('j') }}</strong></time>
                    <div>
                        <h3>{{ $next->title }}</h3>
                        <p>{{ $next->application->company }} · {{ $next->application->position }}</p>
                        <div class="dash-time"><strong>{{ $local->format('H:i') }}</strong> · {{ $next->format === 'Online' ? 'Online' : $next::FORMATS[$next->format] }}</div>
                    </div>
                </a>
                <div class="dash-schedule-footer">
                    <div>
                        <span>Giờ của bạn · {{ $today->timezoneName }}</span>
                        <small>
                            @if($next->timezone !== $today->timezoneName)
                                {{ $next->starts_at->tz($next->timezone)->format('H:i d/m/Y') }} · {{ $next->timezone }}
                            @else
                                {{ $local->format('H:i · d/m/Y') }}
                            @endif
                        </small>
                    </div>
                    <a href="{{ route('calendar') }}">Xem lịch</a>
                </div>
            @else
                <div class="dash-empty">
                    <p>Chưa có lịch phỏng vấn</p>
                    <a class="dash-link" href="{{ route('applications.index') }}">Xem hồ sơ</a>
                </div>
            @endif
        </section>
    </div>

    <section class="dash-panel dash-recent">
        @if($suggestions->isNotEmpty())
        <header><h2>JD gợi ý từ TopCV</h2><a class="dash-link" href="{{ route('jobs.index') }}">Xem tất cả</a></header>
        @foreach($suggestions as $job)
            <a class="dash-row" href="{{ route('applications.create', ['listing_url' => $job->url]) }}">
                <span class="dash-initial" aria-hidden="true">{{ $job->companyInitials() }}</span>
                <span class="dash-job"><strong>{{ $job->position }}</strong><span>{{ $job->company }} · {{ $job->salary_text }}</span></span>
                <span class="dash-status" data-status="Saved">Dùng JD</span>
                <span class="dash-open" aria-hidden="true">→</span>
            </a>
        @endforeach
        @else
        <header><h2>Hồ sơ gần đây</h2><a class="dash-link" href="{{ route('applications.index') }}">Xem tất cả</a></header>
        @forelse($recent as $app)
            <a class="dash-row" href="{{ route('applications.show',$app) }}">
                <span class="dash-initial" aria-hidden="true">{{ $app->companyInitials() }}</span>
                <span class="dash-job">
                    <strong>{{ $app->position }}</strong>
                    <span>{{ $app->company }}{{ $app->location ? ' · '.$app->location : '' }}</span>
                </span>
                <span class="dash-status" data-status="{{ $app->status }}">{{ $app->status === 'Offer' ? 'Offer' : $app::LABELS[$app->status] }}</span>
                <span class="dash-open">Mở</span>
            </a>
        @empty
            <p class="dash-message">Chưa có hồ sơ. <a class="dash-link" href="{{ route('jobs.index') }}">Chọn tin tuyển dụng từ TopCV</a> hoặc <a class="dash-link" href="{{ route('applications.create') }}">thêm thủ công</a> để bắt đầu.</p>
        @endforelse
        @endif
    </section>
</div>
@endsection
