@extends('layouts.app')
@section('title'){{ $version->resume->name }} · V{{ $version->number }}@endsection
@section('actions')
    <form method="post" action="{{ route('versions.duplicate',$version) }}"><x-receipt/><button class="btn ghost"><i data-lucide="files"></i>Nhân bản</button></form>
    <button class="btn ghost" type="button" data-print><i data-lucide="printer"></i>In / Lưu PDF</button>
    @if(!$version->resume->archived_at)<a class="btn" href="{{ route('versions.edit',$version) }}">Tạo phiên bản mới</a>@endif
@endsection
@section('content')
<article class="card cv flow">
    <div><h1>{{ $version->snapshot['title'] }}</h1><p>{{ $version->snapshot['contact']??'' }}</p></div>
    @foreach(['summary'=>'Giới thiệu','experience'=>'Kinh nghiệm','skills'=>'Kỹ năng','education'=>'Học vấn'] as $key=>$label)
        @if(!empty($version->snapshot[$key]))<section><h2>{{ $label }}</h2><p class="whitespace-pre-line">{{ $version->snapshot[$key] }}</p></section>@endif
    @endforeach
</article>
@endsection
