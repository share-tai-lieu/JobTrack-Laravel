@extends('layouts.guest')
@section('title', 'Tạo mật khẩu mới')
@section('content')
<section class="auth-wrap"><form class="card auth-card flow" method="post" action="{{ route('password.update') }}">
    @csrf
    <div><h1>Tạo mật khẩu mới</h1><p class="muted">Liên kết chỉ dùng được một lần và sẽ hết hạn.</p></div>
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
    <x-field name="password" label="Mật khẩu mới" type="password" autocomplete="new-password" required />
    <x-field name="password_confirmation" label="Nhập lại mật khẩu mới" type="password" autocomplete="new-password" required />
    <button class="btn large">Lưu mật khẩu mới</button>
</form></section>
@endsection
