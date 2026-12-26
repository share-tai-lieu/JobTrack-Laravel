@extends('layouts.app')
@section('title','Phân tích ứng tuyển')
@section('customHeader','1')
@section('content')
@php
    $actionTab=request('tab')==='actions';
    $decimal=fn($n) => $n===null ? '—' : str_replace('.', ',', (string)round((float)$n, 1));
    $offerRate=$values['submitted']? $decimal($values['Offer']*100/$values['submitted']).'%':'—';
    $periods=['Tất cả'=>null,'30 ngày'=>$today->subDays(29),'90 ngày'=>$today->subDays(89),'1 năm'=>$today->subYearNoOverflow()->addDay()];
    $hasCustom = isset($filters['source']) || isset($filters['from']) || isset($filters['to']);
    $targets = [
        'weekly_applications' => ['Nộp hồ sơ · Tuần này', $activity->week],
        'monthly_interviews' => ['Vào phỏng vấn · Tháng này', $activity->month_interviews],
        'target_offers' => ['Nhận offer · Tháng này', $activity->month_offers],
    ];
@endphp
<div class="jt-section jt-insights">
    <header class="sect-head">
        <h1>Phân tích ứng tuyển</h1>
        @if(!$actionTab)
        <div class="sect-tools">
            <div class="sect-toggle">
                @foreach($periods as $label=>$from)
                    @php($params = $from?['from'=>$from->toDateString(),'to'=>$today->toDateString()]:[])
                    <a href="{{ route('analytics',$params) }}" @if($params==$filters)aria-current="true"@endif>{{ $label }}</a>
                @endforeach
            </div>
            <details class="sect-popup insights-filter">
                <summary class="sect-btn" aria-label="Lọc ngày và nguồn" title="Lọc ngày và nguồn"><i data-lucide="sliders-horizontal"></i></summary>
                <div><form method="get">
                    <x-field type="date" name="from" label="Nộp từ ngày" :value="request('from')"/>
                    <x-field type="date" name="to" label="Đến ngày" :value="request('to')"/>
                    <x-field name="source" label="Nguồn" placeholder="Mọi nguồn" :value="request('source')"/>
                    <button class="sect-btn primary">Áp dụng</button>
                </form></div>
            </details>
            <a href="{{ route('analytics',$filters) }}" class="sect-btn" title="Làm mới phân tích" aria-label="Làm mới phân tích"><i data-lucide="refresh-cw"></i></a>
        </div>
        @endif
    </header>
    <nav class="sect-tabs" aria-label="Mục phân tích">
        <a @if(!$actionTab)aria-current="page"@endif href="{{ route('analytics',$filters) }}">Hiệu suất</a>
        <a @if($actionTab)aria-current="page"@endif href="{{ route('analytics',[...$filters,'tab'=>'actions']) }}">Cần hành động @if($actions->count())<span>{{ $actions->count() }}</span>@endif</a>
    </nav>
    @if($actionTab)
        <section class="sect-box insights-actions">
            <h2><i data-lucide="list-checks"></i> Hồ sơ cần hành động</h2>
            @forelse($actions as $row)<x-job :app="$row['app']" :reasons="$row['reasons']"/>@empty<x-empty icon="circle-check">Hôm nay bạn chưa có việc đến hạn.</x-empty>@endforelse
        </section>
    @else
    @if($hasCustom)
        <div class="sect-tools insights-period">
            @isset($filters['from']) Từ {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} @endisset
            @isset($filters['to']) đến {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') }} @endisset
            @isset($filters['source']) · {{ $filters['source'] }} @endisset
            <a class="sect-action" href="{{ route('analytics') }}">Xóa lọc</a>
        </div>
    @endif
    <div class="sect-box insights-kpis">
        <div><span>Hồ sơ đang mở</span><b>{{ $open }}</b><small>{{ $closed }} đã đóng</small></div>
        <div><span>Phản hồi đầu tiên</span><b>{{ $decimal($timing->response_days) }}@if($timing->response_days!==null)<em> ngày</em>@endif</b><small>Trung bình từ lúc nộp đơn</small></div>
        <div><span>Đến phỏng vấn</span><b>{{ $decimal($timing->interview_days) }}@if($timing->interview_days!==null)<em> ngày</em>@endif</b><small>{{ $timing->offer_days!==null?'Offer sau '.$decimal($timing->offer_days).' ngày':'Trung bình từ lúc nộp đơn' }}</small></div>
        <div><span>Tỷ lệ nhận Offer</span><b>{{ $offerRate }}</b><small>{{ $activity->week }} hồ sơ tuần này</small></div>
    </div>
    <div class="insights-split">
        <section class="sect-box">
            <div class="sect-tools sect-between"><h2><i data-lucide="layers"></i>Phễu chuyển đổi</h2><span class="insights-rate">Đề nghị <strong>{{ $offerRate }}</strong></span></div>
            @if($values['submitted'])
                @foreach(\App\Services\Tracking::METRICS as $key=>$label)
                    @php($rate=$decimal(100*$values[$key]/$values['submitted']))
                    <a class="insights-step step-{{ $key }}" href="{{ route('applications.index',[...$filters,'metric'=>$key]) }}">
                        <span>{{ $label }}</span>
                        <progress value="{{ $values[$key] }}" max="{{ $values['submitted'] }}">{{ $rate }}%</progress>
                        <span><strong>{{ $values[$key] }}/{{ $values['submitted'] }}</strong> {{ $rate }}%</span>
                    </a>
                @endforeach
                <small>Kết quả đến hiện tại theo ngày nộp. Mỗi hồ sơ chỉ tính một lần ở từng mốc.</small>
            @else
                <x-empty icon="chart-no-axes-combined">Chưa có dữ liệu ứng tuyển trong khoảng này.</x-empty>
            @endif
        </section>
        <section class="sect-box insights-activity">
            <header class="sect-tools sect-between">
                <h2><i data-lucide="target"></i>Mục tiêu ứng tuyển</h2>
                <details class="sect-popup insights-filter" @if($errors->hasAny(array_keys($targets))) open @endif>
                    <summary class="sect-btn"><i data-lucide="pencil"></i>Đặt mục tiêu</summary>
                    <div><form method="post" action="{{ route('goals.update') }}">
                        @csrf @method('PUT')
                        @foreach($targets as $name => [$label, $amount])
                            <x-field type="number" min="1" max="2147483647" :name="$name" :label="$label" :value="$goals?->{$name}"/>
                        @endforeach
                        <small>Để trống để tắt từng mục tiêu.</small>
                        <button class="sect-btn primary">Lưu mục tiêu</button>
                    </form></div>
                </details>
            </header>
            <div>
            @foreach($targets as $name => [$label, $amount])
                <div class="sect-tools sect-between">
                    <span>{{ $label }}</span>
                    @if($goals?->{$name})
                        <progress class="w-24 accent-blue-600" aria-label="{{ $label }}" max="{{ $goals->{$name} }}" value="{{ min($amount,$goals->{$name}) }}"></progress>
                    @endif
                    <strong>{{ $amount }}@if($goals?->{$name}) / {{ $goals->{$name} }}@endif</strong>
                </div>
            @endforeach
            </div>
            <small>Tuần bắt đầu vào thứ Hai. Các số liệu này độc lập với bộ lọc ngày nộp.</small>
        </section>
    </div>
    <section class="sect-box insights-sources">
        <div class="sect-tools sect-between"><h2><i data-lucide="chart-no-axes-combined"></i>Nguồn ứng tuyển</h2><small>{{ $sources->count() }} nguồn</small></div>
        @if($sources->isEmpty())<x-empty>Chưa có dữ liệu nguồn ứng tuyển.</x-empty>@else
        <div class="insights-table" role="region" tabindex="0" aria-label="Hiệu quả nguồn ứng tuyển">
            <table>
                <thead><tr><th>Nguồn</th><th>Tỷ trọng</th><th>Hồ sơ</th><th>Phỏng vấn</th><th>Offer</th></tr></thead>
                <tbody>
                @foreach($sources as $row)
                    @php($params=array_merge($filters,$row->source!==null?['source'=>$row->source]:['unknown'=>1]))
                    <tr>
                        <td><a href="{{ route('applications.index',[...$params,'metric'=>'submitted']) }}">{{ $row->source??'Chưa xác định' }}</a></td>
                        <td><progress max="{{ $values['submitted'] }}" value="{{ $row->total }}" aria-label="Tỷ trọng hồ sơ">{{ round(100*$row->total/$values['submitted'],1) }}%</progress></td>
                        <td>{{ $row->total }}</td>
                        @foreach(['Interview'=>$row->interviews,'Offer'=>$row->offers] as $metric=>$amount)
                            <td>@if($amount)<a class="source-{{ $metric }}" href="{{ route('applications.index',[...$params,'metric'=>$metric]) }}">{{ $amount }} ({{ $decimal($amount*100/$row->total) }}%)</a>@else — @endif</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>
    @endif
</div>
@endsection
