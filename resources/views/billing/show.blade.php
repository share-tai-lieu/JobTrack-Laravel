@extends('layouts.app')
@section('title','Đơn hàng · '.$order->transfer_code)
@section('subtitle','Pro · '.$order->duration_days.' ngày · '.number_format($order->amount,0,',','.').' ₫')
@section('actions')<a class="btn ghost" href="{{ route('orders.index') }}">Lịch sử đơn hàng</a>@endsection
@section('content')
<section class="card flow">
    @php($state=$order->effectiveStatus())
    <h2>{{ $order::LABELS[$state] }}</h2>
    @if($order->provider==='demo')<p>Đơn thử nghiệm. Không chuyển tiền thật.</p>@endif
    @if($state==='completed' && $membership?->pro_expires_at)
        <p>Hạn Pro hiện tại · {{ $membership->pro_expires_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }}</p>
    @elseif($state==='pending')
        <p>Hạn thanh toán · {{ $order->expires_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }}</p>
    @endif
    <p>Nếu đã trả tiền nhưng chưa có quyền lợi, đừng thanh toán lại. Gửi mã <strong>{{ $order->transfer_code }}</strong> cho quản trị viên để kiểm tra.</p>
    @if(Route::has('orders.simulate') && $order->provider==='demo' && in_array($state,['pending','cancelled','expired']) && !$order->events()->exists())
        <div class="actions">
            <form method="post" action="{{ route('orders.simulate',$order) }}">@csrf
                <button name="scenario" value="valid" class="btn">{{ $state==='pending'?'Mô phỏng thanh toán':'Mô phỏng tiền đến trễ' }}</button>
                <button name="scenario" value="mismatch" class="btn ghost">Mô phỏng thiếu tiền</button>
            </form>
            @if($state==='pending')
                <form method="post" action="{{ route('orders.cancel',$order) }}">@csrf<button class="btn ghost">Hủy đơn</button></form>
            @endif
        </div>
    @endif
</section>
@endsection
