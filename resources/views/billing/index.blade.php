@extends('layouts.app')
@section('title','Gói dịch vụ')
@section('subtitle','Xem thời hạn gói và tra cứu các lần nâng cấp.')
@section('content')
<div class="fields">
    <section class="card flow">
        <h2><i data-lucide="badge-check"></i> Gói hiện tại · {{ $membership?->tier==='pro' && $membership->pro_expires_at?->isFuture() ? 'Pro' : 'Free' }}</h2>
        <p>Quản lý ứng tuyển, lịch phỏng vấn, kho CV và phân tích. Bạn vẫn có thể xem hồ sơ khi hết hạn Pro.</p>
        @if($membership?->pro_expires_at)<strong>Hạn Pro · {{ $membership->pro_expires_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }}</strong>@endif
    </section>
    <section class="card flow">
        @if(Route::has('orders.store'))
            <h2>Pro thử nghiệm · {{ number_format(config('commerce.amount'),0,',','.') }} ₫ / {{ config('commerce.days') }} ngày</h2>
            <p>Chỉ mô phỏng thời hạn Pro. Không thu tiền, không tự động gia hạn và chưa cấp lượt AI thật. Khi cần hỗ trợ, gửi mã đơn cho quản trị viên.</p>
            @if(auth()->user()->hasVerifiedEmail())
                <form method="post" action="{{ route('orders.store') }}">@csrf
                    <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                    <button class="btn"><i data-lucide="plus"></i>Tạo đơn thử nghiệm</button>
                </form>
            @else
                <a class="link" href="{{ route('account.edit') }}">Xác minh email để tạo đơn</a>
            @endif
        @else
            <h2>Pro chưa mở bán</h2>
        @endif
    </section>
</div>
<section class="card flow">
    <h2>Lịch sử đơn hàng</h2>
    @forelse($orders as $order)
        <a class="flex items-center justify-between border-t border-slate-200 pt-4" href="{{ route('orders.show',$order) }}">
            <strong class="link">{{ $order->transfer_code }}</strong>
            <span>{{ $order->created_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }}</span>
            <span>{{ number_format($order->amount,0,',','.') }} ₫</span>
            <span>{{ $order::LABELS[$order->effectiveStatus()] }}</span>
            <i data-lucide="chevron-right"></i>
        </a>
    @empty
        <p>Bạn chưa có đơn hàng nào.</p>
    @endforelse
    {{ $orders->links() }}
</section>
@endsection
