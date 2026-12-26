@extends('layouts.app')
@section('title','Lịch phỏng vấn')
@section('customHeader','1')
@section('content')
@php
    $zone = auth()->user()->timezone;
    $url = fn (array $changes) => route('calendar', array_merge($filters, $changes));
    $showForm = $errors->hasAny(['application_id','starts_at','title','overlap','duration_minutes']) || request()->filled('job') || request()->boolean('new');
    $categories = ['all'=>'Tất cả', 'upcoming'=>'Sắp tới', 'today'=>'Hôm nay', 'overdue'=>'Quá hạn', 'completed'=>'Đã xong'];
    if (isset($counts['cancelled']) || $category === 'cancelled') $categories['cancelled'] = 'Đã hủy';
@endphp
<div class="jt-section jt-schedule">
    <header class="sect-head">
        <h1>Lịch phỏng vấn <span>{{ $counts['all'] }}</span></h1>
        <div class="sect-tools">
            @if($meetings->isNotEmpty())
            <a class="sect-btn" href="{{ $url(['export'=>1]) }}" title="Tải lịch theo bộ lọc hiện tại (.ics)"><i data-lucide="download"></i>Xuất lịch</a>
            @endif
            <a class="sect-btn primary" href="{{ $jobs->isEmpty()?route('applications.create'):$url(['new'=>1]) }}">
                <i data-lucide="plus"></i>{{ $jobs->isEmpty()?'Thêm hồ sơ':'Đặt lịch' }}
            </a>
        </div>
    </header>
    @if($showForm && $jobs->isNotEmpty())
        <section class="sect-new">
            <a class="sect-close" aria-label="Đóng biểu mẫu" href="{{ $url([]) }}"><i data-lucide="x"></i></a>
            @include('interviews.form')
        </section>
    @endif
    <nav class="sect-tabs" aria-label="Chế độ xem lịch phỏng vấn">
        @foreach(['list'=>'Danh sách','week'=>'Tuần','month'=>'Tháng'] as $key=>$label)
        <a href="{{ $url(['mode'=>$key]) }}" @if($key===$mode)aria-current="page"@endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="sect-tools sect-between sect-filters">
        <div class="sect-chips">
        @foreach($categories as $key=>$label)
            <a href="{{ $url(['category'=>$key]) }}" @if($key===$category)aria-current="true"@endif>{{ $label }} ({{ $counts[$key]??0 }})</a>
        @endforeach
        </div>
        <form class="sect-tools sect-auto" method="get">
            @foreach(Arr::except($filters,['company','format']) as $key=>$filter)
                <input type="hidden" name="{{ $key }}" value="{{ $filter }}">
            @endforeach
            <select name="format" aria-label="Lọc hình thức phỏng vấn">
                <option value="">Tất cả hình thức</option>
                @foreach(\App\Models\Interview::FORMATS as $key=>$label)
                    <option value="{{ $key }}" @selected(($filters['format']??'')===$key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="company" aria-label="Lọc công ty">
                <option value="">Tất cả công ty</option>
                @foreach($companies as $company)<option @selected(($filters['company']??'')===$company)>{{ $company }}</option>@endforeach
            </select>
            <noscript><button class="sect-btn">Lọc</button></noscript>
        </form>
    </div>
    @if($mode==='list')
    <section class="sect-box">
        @forelse($meetings as $item)
            @php
                $local = $item->starts_at->tz($zone);
                $status = match ($item->category) {
                    'completed'=>'Đã hoàn thành', 'cancelled'=>'Đã hủy', 'overdue'=>'Quá hạn',
                    'today'=>'Hôm nay lúc '.$local->format('H:i'),
                    default=>'Còn '.(int)$today->diffInDays($local->copy()->startOfDay()).' ngày'
                };
                $symbol = match ($item->format) {'Online'=>'video','Phone'=>'phone','On-site'=>'map-pin',default=>'calendar-days'};
            @endphp
            <article class="agenda-entry is-{{ $item->category }}">
                <div class="agenda-when">
                    <time datetime="{{ $local->toIso8601String() }}" title="{{ $zone }}"><b>{{ $local->format('H:i') }}</b> {{ $local->format('d/m/y') }}</time>
                    <span><i data-lucide="{{ $symbol }}"></i>{{ $item::FORMATS[$item->format] }}</span>
                    @if($item->timezone!==$zone)<small>{{ $item->starts_at->tz($item->timezone)->format('d/m H:i') }} · {{ $item->timezone }}</small>@endif
                </div>
                <div class="agenda-summary">
                    <div class="sect-tools">
                        <h3>{{ $item->title }}</h3>
                        @if($item->format==='Online' && filter_var($item->location, FILTER_VALIDATE_URL) && in_array(parse_url($item->location,PHP_URL_SCHEME),['https','http'],true))
                            <a class="sect-action" href="{{ $item->location }}" target="_blank" rel="noopener noreferrer"><i data-lucide="arrow-up-right"></i>Tham gia</a>
                        @elseif($item->location)<span>{{ $item->location }}</span>@endif
                    </div>
                    <a href="{{ route('applications.show',$item->application) }}"><strong>{{ $item->application->position }}</strong> · {{ $item->application->company }}</a>
                    @if($item->preparation || $item->notes)
                        <details><summary>{{ $item->preparation?'Việc cần chuẩn bị':'Ghi chú' }}</summary>
                            <p>{{ $item->preparation }}</p><p>{{ $item->notes }}</p>
                        </details>
                    @endif
                </div>
                <span class="agenda-status">{{ $status }}</span>
                <div class="sect-tools">
                    <a class="sect-btn compact" href="{{ route('interviews.edit',$item) }}">Cập nhật</a>
                    <a class="sect-icon" aria-label="Tải ICS của {{ $item->title }}" title="Tải ICS" href="{{ route('interviews.ics',$item) }}"><i data-lucide="download"></i></a>
                </div>
            </article>
        @empty
            <x-empty icon="calendar-days">{{ count(array_intersect_key($filters,array_flip(['category','format','company'])))?'Không có lịch hẹn phù hợp.':'Bạn chưa có lịch hẹn nào.' }}
            @if($jobs->isEmpty())<p>Thêm một hồ sơ đang ứng tuyển để đặt lịch.</p>@endif</x-empty>
        @endforelse
        @if($meetings->total())
        <footer class="sect-foot">
            <form class="sect-auto" method="get">
                @foreach(Arr::except($filters,['size']) as $key=>$filter)<input type="hidden" name="{{ $key }}" value="{{ $filter }}">@endforeach
                <select name="size" aria-label="Số lịch hẹn mỗi trang">
                    @foreach([10,20,50] as $size)<option value="{{ $size }}" @selected($size===$meetings->perPage())>{{ $size }} lịch hẹn / trang</option>@endforeach
                </select>
                <noscript><button>Áp dụng</button></noscript>
            </form>
            <span>{{ $meetings->firstItem() }}–{{ $meetings->lastItem() }} trên {{ $meetings->total() }}</span>
            <x-pager :rows="$meetings"/>
        </footer>
        @endif
    </section>
    @else
        @php
            $previous = $mode==='week' ? $day->subWeek() : $day->subMonthNoOverflow();
            $next = $mode==='week' ? $day->addWeek() : $day->addMonthNoOverflow();
        @endphp
        <div class="sect-tools sect-between agenda-nav">
            <h2>{{ $mode==='week' ? $start->format('d/m/Y').' – '.$start->addDays(6)->format('d/m/Y') : 'Tháng '.$day->format('m / Y') }}</h2>
            <div class="sect-tools">
                <a href="{{ $url(['day'=>$previous->toDateString()]) }}" class="sect-btn compact" aria-label="Kỳ trước"><i data-lucide="chevron-left"></i></a>
                <a href="{{ $url(['day'=>null]) }}" class="sect-btn compact">Hôm nay</a>
                <a href="{{ $url(['day'=>$next->toDateString()]) }}" class="sect-btn compact" aria-label="Kỳ sau"><i data-lucide="chevron-right"></i></a>
            </div>
        </div>
        <div class="sect-box agenda-dates">
        @for($i=0; $i<($mode==='week'?7:42); $i++)
            @php($date=$start->addDays($i))
            <section @class(['other-month'=>$mode==='month' && !$date->isSameMonth($day),'is-today'=>$date->isSameDay($today)])>
                <time datetime="{{ $date->toDateString() }}">{{ ['T2','T3','T4','T5','T6','T7','CN'][$i%7] }} · {{ $date->format('d/m') }}</time>
                @foreach($meetings->get($date->toDateString(),[]) as $item)
                    <a class="is-{{ $item->category }}" href="{{ route('interviews.edit',$item) }}">
                        <b>{{ $item->starts_at->tz($zone)->format('H:i') }} {{ $item->application->company }}</b>
                        {{ $item->title }}
                        <small>{{ $item::LABELS[$item->status] }}</small>
                    </a>
                @endforeach
            </section>
        @endfor
        </div>
    @endif
</div>
@endsection
