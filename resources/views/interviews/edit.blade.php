@extends('layouts.app')
@section('title','Cập nhật lịch hẹn')
@section('subtitle'){{ $meeting->application->company }} · {{ $meeting->application->position }}@endsection
@section('actions')<a class="btn ghost" href="{{ route('calendar') }}">Về lịch phỏng vấn</a>@endsection
@section('content')
<div class="max-w-2xl">@include('interviews.form')
<form class="mt-5" action="{{ route('interviews.destroy',$meeting) }}" method="post" data-confirm="Xóa vĩnh viễn lịch nhập nhầm? Nếu cuộc hẹn bị hủy, hãy đổi trạng thái để giữ lịch sử.">
    <x-receipt :version="$meeting->version"/>@method('DELETE')
    <button class="link" name="confirm" value="1">Xóa lịch nhập nhầm</button>
</form></div>
@endsection
