@extends('layouts.app')
@section('title','Quản trị JobTrack')
@section('subtitle','Tài khoản, giao dịch và hỗ trợ người dùng.')
@section('content')
@php
    $roles=['admin'=>'Quản trị viên','candidate'=>'Ứng viên'];
    $states=['active'=>'Hoạt động','suspended'=>'Tạm ngưng','pending_deletion'=>'Chờ xóa','deleted'=>'Đã xóa'];
@endphp
<nav class="actions" aria-label="Quản trị">
    @foreach(['index'=>'Tổng quan','users'=>'Tài khoản','orders'=>'Đơn hàng','audits'=>'Nhật ký'] as $key=>$label)
        <a class="btn {{ request()->routeIs('admin.'.$key)?'':'ghost' }}" href="{{ route('admin.'.$key) }}">{{ $label }}</a>
    @endforeach
    <a class="btn ghost" href="{{ url('/admin/data-requests') }}">Yêu cầu dữ liệu</a>
</nav>
@isset($counts)
    <div class="grid grid-cols-4 gap-4">
        @foreach($counts as $label=>$value)
            <section class="card"><small>{{ $label }}</small><strong class="text-3xl">{{ $value }}</strong></section>
        @endforeach
    </div>
    <p>Thanh toán · {{ Route::has('orders.simulate')?'Chế độ mô phỏng, không thu tiền thật':'Chưa mở bán' }}</p>
@endisset
@isset($users)
    <form class="flex items-end gap-3">
        <x-field name="email" label="Email tài khoản" :value="request('email')" maxlength="254" class="w-96"/>
        <button class="btn">Tìm tài khoản</button>
    </form>
    @forelse($users as $person)
        <section class="card flow">
            <div class="flex items-center justify-between">
                <strong>{{ $person->name }} · {{ $person->email }}</strong>
                <span>{{ $roles[$person->role] }} · {{ $states[$person->status] }}</span>
            </div>
            @if($person->id!==auth()->id() && in_array($person->status,['active','suspended']))
                <details>
                    <summary class="link">Thay đổi quyền hoặc trạng thái</summary>
                    @foreach(['role'=>[$person->role==='admin'?'candidate':'admin',$person->role==='admin'?'Chuyển thành ứng viên':'Cấp quyền quản trị'],'status'=>[$person->status==='active'?'suspended':'active',$person->status==='active'?'Tạm ngưng':'Kích hoạt lại']] as $field=>[$value,$label])
                        <form method="post" class="flex items-end gap-3 mt-3" data-confirm="{{ $label }} cho {{ $person->email }}?" action="{{ route('admin.'.$field,['user'=>$person->id]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                            <label class="field grow">Lý do {{ $field==='role'?'đổi vai trò':'đổi trạng thái' }}<input name="reason" required maxlength="500"></label>
                            <button class="btn ghost">{{ $label }}</button>
                        </form>
                    @endforeach
                </details>
            @endif
        </section>
    @empty
        <p>Không tìm thấy tài khoản.</p>
    @endforelse
    {{ $users->links() }}
@endisset
@isset($orders)
    <form class="flex items-end gap-3">
        <x-field name="code" label="Mã đơn" :value="request('code')" maxlength="100" class="w-96"/>
        <button class="btn">Tra cứu</button>
    </form>
    @forelse($orders as $order)
        <section class="card flow">
            <div class="flex items-center justify-between">
                <strong>{{ $order->transfer_code }} · {{ $order->user?->email ?? 'Đã xóa' }}</strong>
                <span>{{ number_format($order->amount,0,',','.') }} ₫ · {{ $order::LABELS[$order->effectiveStatus()] }}</span>
            </div>
            <p>Hạn Pro · {{ $memberships->get($order->user_id)?->pro_expires_at?->tz(auth()->user()->timezone)->format('H:i d/m/Y') ?? 'Chưa có' }}</p>
            @foreach($order->events as $event)
                <p>{{ $event->transaction_ref }} · {{ number_format($event->amount,0,',','.') }} {{ $event->currency }} ·
                    {{ ['review'=>'Chờ đối soát','duplicate'=>'Đã xử lý trước đó','granted'=>'Đã cấp Pro','rejected'=>'Từ chối'][$event->result] ?? $event->result }}</p>
                @if($event->reviewed_at)
                    <small>{{ $event->reviewed_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }} · {{ $event->reviewed_by }} · {{ $event->resolution }}</small>
                @elseif($event->result==='review' && Route::has('admin.review') && $order->provider==='demo')
                    <form method="post" class="flex items-end gap-3" action="{{ route('admin.review',$order) }}">
                        @csrf <input type="hidden" name="event" value="{{ $event->id }}">
                        <label class="field grow">Lý do đối soát<input required name="reason" maxlength="500"></label>
                        @if($order->status==='review' && $order->amount===$event->amount && $order->currency===$event->currency)
                            <button class="btn" name="decision" value="approve">Xác nhận giao dịch</button>
                        @endif
                        <button class="btn ghost" name="decision" value="reject">Từ chối</button>
                    </form>
                @endif
            @endforeach
        </section>
    @empty
        <p>Không tìm thấy đơn hàng.</p>
    @endforelse
    {{ $orders->links() }}
    @foreach($unmatched as $event)
        <p>Chưa khớp đơn · {{ $event->order_ref }} · {{ $event->transaction_ref }} · {{ $event->amount }} {{ $event->currency }}</p>
    @endforeach
    {{ $unmatched->links() }}
@endisset
@isset($audits)
    @forelse($audits as $audit)
        <section class="card flow">
            <strong>{{ $emails[$audit->actor_id] ?? 'Đã xóa' }} → {{ $emails[$audit->target_id] ?? 'Đã xóa' }}</strong>
            <p>{{ $roles[$audit->old_role] }} · {{ $states[$audit->old_status] }} → {{ $roles[$audit->new_role] }} · {{ $states[$audit->new_status] }}</p>
            <small>{{ $audit->created_at->tz(auth()->user()->timezone)->format('H:i d/m/Y') }} · {{ $audit->reason }}</small>
        </section>
    @empty
        <p>Chưa có thay đổi tài khoản.</p>
    @endforelse
    {{ $audits->links() }}
@endisset
@endsection
