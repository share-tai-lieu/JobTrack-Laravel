@extends('layouts.app')
@section('title','Không thể lưu thay đổi')
@section('content')
<div class="card flow"><p>{{ $exception->getMessage() ?: 'Dữ liệu đã thay đổi. Hãy kiểm tra lại trước khi tiếp tục.' }}</p><a class="link" href="{{ route('dashboard') }}">Quay lại tổng quan</a></div>
@endsection
