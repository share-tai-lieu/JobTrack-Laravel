@extends('layouts.app')
@section('title', 'Xác minh email')
@section('subtitle', 'Xác minh email để bảo vệ quyền truy cập vào các thao tác nhạy cảm.')
@section('content')
<section class="card flow">
    <p>Hãy mở liên kết xác minh gửi đến <strong>{{ auth()->user()->email }}</strong> trước khi liên kết hết hạn.</p>
    @if(config('mail.default')==='log')<p class="muted">Bản chạy cục bộ chỉ ghi thư vào nhật ký. Hệ thống chưa kết nối hộp thư thật.</p>@endif
    @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn">Gửi lại liên kết</button></form>
</section>
@endsection
