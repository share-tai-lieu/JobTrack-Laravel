@extends('layouts.app')
@section('title',$trash?'Thùng rác':'Hồ sơ ứng tuyển')
@section('subtitle'){{ $jobs->total() }} hồ sơ @if(request('metric')) · {{ \App\Services\Tracking::METRICS[request('metric')] }} @endif @if(request('unknown')) · Nguồn chưa xác định @endif @endsection
@section('actions')
@if($trash)
    <a href="{{ route('applications.index',session('jobs_filters',[])) }}" class="btn ghost">Về danh sách</a>
@else
    <a class="btn ghost" href="{{ route('applications.trash') }}"><i data-lucide="trash-2"></i>Thùng rác</a>
    <a class="btn" href="{{ route('applications.create') }}"><i data-lucide="plus"></i>Thêm hồ sơ</a>
@endif
@endsection
@section('content')
<form class="card filters job-filters" method="get">
    <x-field name="q" label="Tìm kiếm" placeholder="Công ty hoặc vị trí" type="search" :value="request('q')"/>
    <details class="filter-options" open @if(!count(array_filter(Arr::except($filters,['q','metric','unknown','sort']))) && ($filters['sort']??'updated_at')==='updated_at') data-compact @endif>
    <summary>Bộ lọc và sắp xếp</summary>
    <x-field name="source" label="Nguồn" placeholder="Mọi nguồn" :value="request('source')"/>
    <x-field name="status" label="Trạng thái" :options="[''=>'Tất cả']+\App\Models\Application::LABELS" :value="request('status')"/>
    <x-field name="sort" label="Sắp xếp" :options="['updated_at'=>'Mới cập nhật','applied_at'=>'Mới nộp','deadline_at'=>'Gần hạn nộp']" :value="request('sort')"/>
    <x-field name="from" label="Nộp từ ngày" type="date" :value="request('from')"/>
    <x-field name="to" label="Đến ngày" type="date" :value="request('to')"/>
    </details>
    @if(request('metric'))<input type="hidden" name="metric" value="{{ request('metric') }}">@endif
    @if(request('unknown'))<input type="hidden" name="unknown" value="1">@endif
    <div class="actions"><button class="btn"><i data-lucide="search"></i>Lọc hồ sơ</button><a class="link" href="{{ url()->current() }}">Xóa lọc</a></div>
</form>
<section class="card">
@forelse($jobs as $app)
    @if($trash)
    <div class="job">
        <div class="grow"><b>{{ $app->position }}</b><small>{{ $app->company }} · Xóa ngày {{ $app->deleted_at->tz(auth()->user()->timezone)->format('d/m/Y') }}</small></div>
        <form method="post" action="{{ route('applications.restore',$app) }}"><x-receipt :version="$app->version"/><button class="btn ghost">Khôi phục</button></form>
    </div>
    @else
        <x-job :app="$app"/>
    @endif
@empty
    <x-empty>{{ count(array_filter($filters))?'Không tìm thấy hồ sơ phù hợp. Hãy thử xóa bộ lọc.':($trash?'Thùng rác đang trống.':'Hãy thêm vị trí đầu tiên để bắt đầu theo dõi.') }}</x-empty>
@endforelse
<x-pager :rows="$jobs"/>
</section>
@endsection
