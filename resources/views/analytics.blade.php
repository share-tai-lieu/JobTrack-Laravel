@extends('layouts.app')
@section('title','Phân tích')
@section('subtitle','Lọc theo ngày nộp · Kết quả đến hiện tại. Chọn một con số để xem các hồ sơ tương ứng.')
@section('content')
<form method="get" class="card filters">
    <x-field type="date" name="from" label="Nộp từ ngày" :value="request('from')"/>
    <x-field type="date" name="to" label="Đến ngày" :value="request('to')"/>
    <x-field name="source" label="Nguồn" placeholder="Mọi nguồn" :value="request('source')"/>
    <div class="actions"><button class="btn">Áp dụng</button><a class="link" href="{{ route('analytics') }}">Xóa lọc</a></div>
</form>
@if(!$values['submitted'])
    <section class="card"><x-empty icon="chart-no-axes-combined">Chưa có dữ liệu ứng tuyển trong khoảng này.</x-empty></section>
@else
<div class="cols">
    <section class="card flow">
        <h2>Hiệu suất ứng tuyển</h2>
        @foreach(\App\Services\Tracking::METRICS as $key=>$label)
            @php($ratio=round(100*$values[$key]/$values['submitted'],1))
            <a class="metric" href="{{ route('applications.index',[...$filters,'metric'=>$key]) }}">
                <div class="spread"><b>{{ $label }}</b><span>{{ $values[$key] }}/{{ $values['submitted'] }} · <b>{{ $ratio }}%</b></span></div>
                <progress value="{{ $values[$key] }}" max="{{ $values['submitted'] }}">{{ $ratio }}%</progress>
            </a>
        @endforeach
        <small>Mỗi hồ sơ chỉ tính một lần ở từng mốc. Hồ sơ bỏ qua vòng nào sẽ không được tính vào vòng đó.</small>
    </section>
    <section class="card">
        <h2>Nguồn tuyển dụng</h2>
        @foreach($sources as $row)
        <a class="job" href="{{ route('applications.index',array_merge($filters,['metric'=>'submitted'],$row->source!==null?['source'=>$row->source]:['unknown'=>1])) }}"><span class="grow">{{ $row->source??'Chưa xác định' }}</span><b>{{ $row->total }}</b><i data-lucide="chevron-right"></i></a>
        @endforeach
    </section>
</div>
@endif
@endsection
