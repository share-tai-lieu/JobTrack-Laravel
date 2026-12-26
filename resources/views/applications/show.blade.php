@extends('layouts.app')
@section('title'){{ $app->position }}@endsection
@section('customHeader','1')
@section('content')
@php
    $zone=auth()->user()->timezone;
    $active=in_array($app->status,$app::ACTIVE,true);
    $current=$app->links->firstWhere('is_current',true);
    $compare=route('jobs.compare',['job'=>$app->id]);
    $money=fn($value)=>$value===null?'…':number_format((float)$value, (float)$value===(float)(int)$value?0:2, ',', '.');
@endphp
<article class="ap-detail" data-job-detail>
    <a class="ap-back" href="{{ route('applications.index',session('jobs_filters',[])) }}" data-close-job><i data-lucide="arrow-left"></i>Hồ sơ ứng tuyển</a>
    <div class="ap-heading">
        <span class="ap-mark" aria-hidden="true">{{ $app->companyInitials() }}</span>
        <div class="ap-identity">
            <h1 id="ap-job-heading">{{ $app->position }}</h1>
            <small>{{ implode(' · ',array_filter([$app->company,$app->location,$app->work_mode])) }}</small>
        </div>
        <button type="button" class="ap-dismiss" aria-label="Đóng hồ sơ" data-close-job><i data-lucide="x"></i></button>
        <div class="ap-tools">
            <a class="ap-link" href="{{ $compare }}"><i data-lucide="clipboard-list"></i>Đối chiếu CV & JD</a>
            <a class="ap-button" href="{{ route('applications.edit',$app) }}"><i data-lucide="pencil"></i>Cập nhật hồ sơ</a>
            <form action="{{ route('applications.destroy',$app) }}" method="post" data-confirm="Chuyển hồ sơ và lịch liên quan vào thùng rác? Bạn có thể khôi phục sau.">
                <x-receipt :version="$app->version"/> @method('DELETE')
                <button class="ap-remove" title="Xóa hồ sơ" aria-label="Xóa"><i data-lucide="trash-2"></i></button>
            </form>
        </div>
    </div>
    <div class="ap-meta">
        <span class="ap-status {{ $app->status }}">{{ $app::LABELS[$app->status] }}</span>
        <small>Đã tạo {{ $app->created_at->tz($zone)->format('d/m/Y') }}</small>
    </div>
    <nav class="ap-views" aria-label="Các phần của hồ sơ">
        @foreach(['info'=>'Tổng quan','jd'=>'Mô tả','cv'=>'CV','activity'=>'Hoạt động','interviews'=>'Phỏng vấn'] as $key=>$label)
            <a href="#ap-{{ $key }}" @if($loop->first) aria-current="true" @endif>{{ $label }}@if($key==='interviews') <small>{{ $app->interviews->count() }}</small> @endif</a>
        @endforeach
    </nav>
    <div class="ap-sections">
        <section id="ap-info">
            <h2><i data-lucide="briefcase-business"></i>Thông tin cơ hội</h2>
            <dl>
                @foreach([
                    'Địa điểm'=>$app->location,'Hình thức'=>['Remote'=>'Từ xa','Hybrid'=>'Kết hợp','On-site'=>'Tại văn phòng'][$app->work_mode]??null,
                    'Nguồn tuyển dụng'=>$app->source??'Chưa xác định','Mã tin tuyển dụng'=>$app->job_code,
                    'Ngày nộp'=>$app->applied_at?->format('d/m/Y')??'Chưa nộp','Hạn nộp'=>$app->deadline_at?->tz($zone)->format('d/m/Y H:i'),
                    'Lương tham khảo'=>$app->salary_text
                ] as $label=>$value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value??'Chưa bổ sung' }}</dd></div>
                @endforeach
                @if($app->salary_min!==null||$app->salary_max!==null)
                    <div><dt>Khoảng lương</dt><dd>{{ $money($app->salary_min) }} – {{ $money($app->salary_max) }} {{ $app->currency }} / {{ ['month'=>'tháng','hour'=>'giờ','year'=>'năm'][$app->period] }}</dd></div>
                @endif
                @if($app->url)<div><dt>Tin tuyển dụng</dt><dd><a class="ap-link" href="{{ $app->url }}" target="_blank" rel="noopener noreferrer">Mở tin tuyển dụng<i data-lucide="arrow-up-right"></i></a></dd></div>@endif
            </dl>
        </section>
        <section class="ap-next">
            <h2><i data-lucide="clock-3"></i>Bước tiếp theo</h2>
            <p>{{ $app->next_action??'Chưa đặt bước tiếp theo' }}</p>
            @if($app->next_action_at)<small>{{ $app->next_action_at->tz($zone)->format('d/m/Y H:i') }}</small>@endif
            @if($active)<a class="ap-link" href="{{ route('calendar',['job'=>$app->id]) }}">+ Đặt lịch</a>@endif
        </section>
        <section class="ap-wide">
            <h2>Ghi chú<a class="ap-link" aria-label="Sửa ghi chú" href="{{ route('applications.edit',$app) }}#notes"><i data-lucide="pencil"></i></a></h2>
            <p>{{ $app->notes??'Chưa có ghi chú.' }}</p>
        </section>
        <section class="ap-wide" id="ap-jd">
            <h2><i data-lucide="clipboard-list"></i>Mô tả công việc</h2>
            @if(filled($app->job_description))
                <p>{{ $app->job_description }}</p>
            @else
                <a class="ap-link" href="{{ route('applications.edit',$app) }}#job_description">Bổ sung mô tả công việc</a>
            @endif
        </section>
        <section class="ap-wide" id="ap-cv">
            <h2><i data-lucide="files"></i> CV cho vị trí này</h2>
            @if($current)
                <div class="spread">
                    <a class="ap-link" href="{{ route('versions.show',$current->resumeVersion) }}">Đang chọn · {{ $current->resumeVersion->resume->name }} V{{ $current->resumeVersion->number }}</a>
                    @if($app->applied_at && !$current->submitted_at)
                    <form method="post" action="{{ route('links.submit',$current) }}"><x-receipt/><button class="ap-button">Xác nhận đã gửi</button></form>
                    @endif
                </div>
            @endif
            @forelse($app->links->whereNotNull('submitted_at') as $sent)
                <a class="ap-link" href="{{ route('versions.show',$sent->resumeVersion) }}">Đã gửi {{ $sent->submitted_at->tz($zone)->format('d/m/Y H:i') }} · {{ $sent->resumeVersion->resume->name }} V{{ $sent->resumeVersion->number }}</a>
            @empty<p class="muted">Chưa ghi nhận CV đã gửi.</p>@endforelse
            @if($versions->isNotEmpty())
                <form method="post" action="{{ route('links.store',$app) }}" class="actions items-end">
                    <x-receipt/>
                    <x-field class="grow" name="resume_version_id" label="Phiên bản trong kho" :options="$versions->mapWithKeys(fn($v)=>[$v->id=>$v->resume->name.' · V'.$v->number])" required/>
                    <button class="ap-button">Chọn CV</button>
                </form>
            @else <a class="ap-link" href="{{ route('resumes.create') }}">Tạo CV trong kho →</a>@endif
        </section>
        <section id="ap-activity">
            <h2><i data-lucide="history"></i>Lịch sử ứng tuyển</h2>
            <ol class="history">
            @php($corrected = $app->events->pluck('corrects_id')->filter())
            @php($lastChange = $app->events->whereNotIn('id',$corrected)->firstWhere('kind','status_changed'))
            @foreach($app->events as $event)
                <li><b>{{ $event::LABELS[$event->kind] }}</b>
                    @if($event->reason)<p>{{ $event->reason }}</p>@endif
                    @if($corrected->contains($event->id))<small>Đã hiệu chỉnh</small>
                    @elseif($event->kind==='response_received' || $lastChange?->is($event))
                    <details><summary>Hoàn tác mốc nhập nhầm</summary>
                        <form method="post" action="{{ route('events.correct',$app) }}" data-confirm="Hoàn tác mốc này và tính lại thống kê? Lịch đã hủy không tự mở lại.">
                            <x-receipt :version="$app->version"/>
                            <input type="hidden" name="event" value="{{ $event->id }}">
                            <label class="field">Lý do<input name="reason" required maxlength="500"></label>
                            <button class="btn ghost">Xác nhận hoàn tác</button>
                        </form>
                    </details>
                    @endif
                    @if($event->from_status) <div>{{ $app::LABELS[$event->from_status] }} → {{ $app::LABELS[$event->to_status] }}</div> @endif
                    <small>{{ $event->effective_date?->format('d/m/Y')??$event->occurred_at->tz($zone)->format('d/m/Y H:i') }}</small>
                </li>
            @endforeach
            </ol>
        </section>
        <section id="ap-interviews">
            <h2><i data-lucide="calendar-days"></i>Lịch phỏng vấn</h2>
            @forelse($app->interviews as $meeting)
                <a href="{{ route('interviews.edit',$meeting) }}" class="ap-round"><b>{{ $meeting->title }}</b><small>{{ $meeting->starts_at->tz($zone)->format('d/m/Y H:i') }} · {{ $meeting::LABELS[$meeting->status] }}</small></a>
            @empty<p class="muted">Chưa có lịch hẹn cho vị trí này.</p>@endforelse
        </section>
    </div>
</article>
@endsection
