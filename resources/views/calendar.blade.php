@extends('layouts.app')
@section('title','Lịch phỏng vấn')
@section('subtitle','Giờ Việt Nam (UTC+7) · Sau khi dời lịch, hãy tải lại tệp ICS.')
@section('content')
<div class="cols">
<section class="card">
    <h2>Danh sách cuộc hẹn</h2>
    @forelse($meetings as $item)
    <article class="meeting">
        <span class="day"><b>{{ $item->starts_at->tz(auth()->user()->timezone)->format('d') }}</b>THG {{ $item->starts_at->tz(auth()->user()->timezone)->format('m') }}</span>
        <div class="grow">
            <a class="link" href="{{ route('applications.show',$item->application) }}">{{ $item->application->company }} · {{ $item->title }}</a>
            <p>{{ $item->starts_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }} · {{ $item->duration_minutes }} phút</p>
            @if($item->timezone!==auth()->user()->timezone)<small>{{ $item->starts_at->tz($item->timezone)->format('d/m H:i') }} · {{ $item->timezone }}</small>@endif
            <small>{{ $item::FORMATS[$item->format] }} · {{ $item::LABELS[$item->status] }}</small>
            @if($item->location)<small>{{ $item->location }}</small>@endif
            <div class="actions mt-3"><a class="link" href="{{ route('interviews.edit',$item) }}">Cập nhật</a><a class="link" href="{{ route('interviews.ics',$item) }}"><i data-lucide="download"></i>ICS</a></div>
        </div>
    </article>
    @empty<x-empty icon="calendar-days">Bạn chưa có lịch hẹn nào.</x-empty>@endforelse
    <x-pager :rows="$meetings"/>
</section>
@if($jobs->isNotEmpty())
    @include('interviews.form')
@else
    <section class="card flow"><h2>Đặt lịch phỏng vấn</h2><p>Thêm một hồ sơ đang ứng tuyển để đặt lịch.</p><a href="{{ route('applications.create') }}" class="btn">Thêm hồ sơ</a></section>
@endif
</div>
@endsection
