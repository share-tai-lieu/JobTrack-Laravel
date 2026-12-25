@extends('layouts.app')
@section('back')<a href="{{ route('applications.index',session('jobs_filters',[])) }}" class="link mb-3">← Hồ sơ ứng tuyển</a>@endsection
@section('title',$app->position)
@section('subtitle'){{ $app->company }} · <span class="badge {{ $app->status }}">{{ $app::LABELS[$app->status] }}</span>@endsection
@section('actions')
    <a class="btn" href="{{ route('applications.edit',$app) }}"><i data-lucide="pencil"></i>Cập nhật hồ sơ</a>
    <form action="{{ route('applications.destroy',$app) }}" method="post" data-confirm="Chuyển hồ sơ và lịch liên quan vào thùng rác? Bạn có thể khôi phục sau.">
        <x-receipt :version="$app->version"/> @method('DELETE')
        <button class="btn ghost danger"><i data-lucide="trash-2"></i>Xóa</button>
    </form>
@endsection
@section('content')
<div class="cols">
    <div class="flow">
        <section class="card flow">
            <h2>Thông tin ứng tuyển</h2>
            <dl class="fields">
                @foreach(['Nguồn'=>$app->source??'Chưa xác định','Ngày nộp'=>$app->applied_at?->format('d/m/Y')??'Chưa nộp',
                    'Mã tin'=>$app->job_code,'Hạn nộp'=>$app->deadline_at?->tz(auth()->user()->timezone)->format('d/m/Y H:i'),
                    'Địa điểm'=>$app->location,'Cách làm việc'=>$app->work_mode,'Mức lương'=>$app->salary_text,
                    'Bước tiếp theo'=>$app->next_action,'Hạn hành động'=>$app->next_action_at?->tz(auth()->user()->timezone)->format('d/m/Y H:i')] as $label=>$value)
                    @if(filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                @endforeach
                @if($app->salary_min!==null||$app->salary_max!==null)
                <div><dt>Khoảng lương</dt><dd>{{ $app->salary_min??'…' }} – {{ $app->salary_max??'…' }} {{ $app->currency }} / {{ ['month'=>'tháng','hour'=>'giờ','year'=>'năm'][$app->period] }}</dd></div>
                @endif
            </dl>
            @if($app->url)<a class="link" href="{{ $app->url }}" target="_blank" rel="noopener noreferrer">Mở tin tuyển dụng <i data-lucide="arrow-up-right"></i></a>@endif
            @foreach(['Ghi chú'=>$app->notes,'Mô tả công việc'=>$app->job_description] as $label=>$content)
                @if($content)<div><h3>{{ $label }}</h3><p class="whitespace-pre-line">{{ $content }}</p></div>@endif
            @endforeach
        </section>
        <section class="card flow">
            <h2><i data-lucide="files"></i> CV cho vị trí này</h2>
            @php($current=$app->links->firstWhere('is_current',true))
            @if($current)
            <div class="spread">
                <a class="link" href="{{ route('versions.show',$current->resumeVersion) }}">Đang chọn · {{ $current->resumeVersion->resume->name }} V{{ $current->resumeVersion->number }}</a>
                @if($app->applied_at && !$current->submitted_at)
                <form method="post" action="{{ route('links.submit',$current) }}"><x-receipt/><button class="btn ghost">Xác nhận đã gửi</button></form>
                @endif
            </div>
            @endif
            @forelse($app->links->whereNotNull('submitted_at') as $sent)
                <a class="link" href="{{ route('versions.show',$sent->resumeVersion) }}">Đã gửi {{ $sent->submitted_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }} · {{ $sent->resumeVersion->resume->name }} V{{ $sent->resumeVersion->number }}</a>
            @empty<p class="muted">Chưa ghi nhận CV đã gửi.</p>@endforelse
            @if($versions->isNotEmpty())
                <form method="post" action="{{ route('links.store',$app) }}" class="actions items-end">
                    <x-receipt/>
                    <x-field class="grow" name="resume_version_id" label="Phiên bản trong kho" :options="$versions->mapWithKeys(fn($v)=>[$v->id=>$v->resume->name.' · V'.$v->number])" required/>
                    <button class="btn ghost">Chọn CV</button>
                </form>
            @else <a class="link" href="{{ route('resumes.create') }}">Tạo CV trong kho →</a>@endif
        </section>
        <section class="card">
            <div class="spread"><h2>Lịch phỏng vấn</h2>
            @if(in_array($app->status,$app::ACTIVE))<a class="link" href="{{ route('calendar',['job'=>$app->id]) }}">+ Đặt lịch</a>@endif</div>
            @forelse($app->interviews as $meeting)
                <a href="{{ route('interviews.edit',$meeting) }}" class="job"><b>{{ $meeting->title }}</b><span class="grow">{{ $meeting->starts_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</span>{{ $meeting::LABELS[$meeting->status] }}</a>
            @empty<x-empty icon="calendar-days">Chưa có lịch hẹn cho vị trí này.</x-empty>@endforelse
        </section>
    </div>
    <section class="card">
        <h2><i data-lucide="history"></i>Lịch sử ứng tuyển</h2>
        <ol class="history">
        @foreach($app->events as $event)
            <li><b>{{ $event::LABELS[$event->kind] }}</b>
                @if($event->from_status) <div>{{ $app::LABELS[$event->from_status] }} → {{ $app::LABELS[$event->to_status] }}</div> @endif
                <small>{{ $event->effective_date?->format('d/m/Y')??$event->occurred_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</small>
            </li>
        @endforeach
        </ol>
    </section>
</div>
@endsection
