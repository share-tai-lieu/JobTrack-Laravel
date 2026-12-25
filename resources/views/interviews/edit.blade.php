@extends('layouts.app')
@section('title','Cập nhật lịch hẹn')
@section('subtitle'){{ $meeting->application->company }} · {{ $meeting->application->position }}@endsection
@section('actions')<a class="btn ghost" href="{{ route('calendar') }}">Về lịch phỏng vấn</a>@endsection
@section('content')
<div class="max-w-2xl">@include('interviews.form')</div>
@endsection
