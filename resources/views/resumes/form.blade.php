@extends('layouts.app')
@section('title',$version?'Tạo phiên bản mới':'Tạo CV')
@section('subtitle','Chỉ nhập thông tin bạn muốn đưa vào CV.')
@section('content')
<form method="post" class="card flow" data-draft action="{{ $version?route('versions.store',$version->resume):route('resumes.store') }}">
    <x-receipt/>
    @if(!$version)<x-field name="name" label="Tên lưu trong kho" placeholder="Ví dụ CV lập trình viên" required/>@endif
    <x-field name="title" label="Tiêu đề CV" placeholder="Họ tên · Vị trí ứng tuyển" :value="$version?->snapshot['title']??null" required/>
    <x-field name="contact" label="Thông tin liên hệ" :value="$version?->snapshot['contact']??null"/>
    <x-field name="summary" label="Giới thiệu" type="textarea" rows="3" :value="$version?->snapshot['summary']??null" required/>
    @foreach(['experience'=>'Kinh nghiệm','skills'=>'Kỹ năng','education'=>'Học vấn'] as $key=>$label)
        <x-field :name="$key" :label="$label" type="textarea" rows="4" :value="$version?->snapshot[$key]??null"/>
    @endforeach
    <div class="actions"><button class="btn">Lưu phiên bản</button><a class="link" href="{{ route('resumes.index') }}">Hủy</a></div>
</form>
@endsection
