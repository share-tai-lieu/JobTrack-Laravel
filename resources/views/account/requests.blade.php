@extends('layouts.app')
@section('title', 'Yêu cầu dữ liệu')
@section('content')
@unless($admin ?? false)
<section class="card flow mb-6">
    <h2>Dữ liệu cá nhân</h2>
    @if(auth()->user()->hasVerifiedEmail())
        <p>Tệp JSON được tạo khi tải xuống. Liên kết tải chỉ dành cho bạn và hết hạn sau 15 phút.</p>
        <p>Yêu cầu xóa sẽ khóa tài khoản ngay. Khi quản trị viên duyệt, hồ sơ, CV, lịch và hội thoại sẽ bị xóa vĩnh viễn. Lịch sử giao dịch và nhật ký quản trị được giữ lại. Bản thử nghiệm chưa có thời hạn duyệt cố định.</p>
        <form class="flow" method="post" action="{{ route('data.store') }}">
            @csrf
            <x-field name="current_password" type="password" autocomplete="current-password" label="Nhập lại mật khẩu" required/>
            <label><input type="checkbox" name="confirm" value="1" required> Tôi đã đọc và hiểu tác động của thao tác đã chọn.</label>
            <div class="actions"><button class="btn" name="kind" value="export">Tạo liên kết tải dữ liệu</button>
                <button class="btn ghost" name="kind" value="delete" onclick="return confirm('Khóa ngay tài khoản và gửi yêu cầu xóa vĩnh viễn?')">Yêu cầu xóa tài khoản</button></div>
        </form>
    @else
        <a class="link" href="{{ route('account.edit') }}">Xác minh email trước khi gửi yêu cầu</a>
    @endif
</section>
@endunless
<section class="card flow">
    <h2>Lịch sử yêu cầu</h2>
    @forelse($requests as $item)
        <article class="flow border-t pt-4">
            <strong>{{ $item->kind==='export'?'Xuất dữ liệu':'Xóa tài khoản' }} · {{ ['pending'=>'Chờ duyệt','completed'=>'Hoàn tất','rejected'=>'Từ chối','processing'=>'Đang xử lý','cancelled'=>'Đã hủy'][$item->status] }}</strong>
            <small>{{ Illuminate\Support\Carbon::parse($item->requested_at)->tz(auth()->user()->timezone)->format('d/m/Y H:i') }} · {{ $item->id }}</small>
            @if($item->reason)<p>{{ $item->reason }}</p>@endif
            @if($admin ?? false)
                @if($item->kind==='delete' && $item->status==='pending')
                    <form class="actions" method="post" action="{{ route('admin.data.resolve',$item->id) }}" data-confirm="Xác nhận quyết định xử lý yêu cầu xóa?">
                        @csrf @method('patch')
                        <input name="reason" maxlength="400" required placeholder="Lý do xử lý" aria-label="Lý do xử lý">
                        <button class="btn ghost" name="decision" value="rejected">Từ chối và mở khóa</button>
                        <button class="btn" name="decision" value="completed">Xóa vĩnh viễn</button>
                    </form>
                @endif
            @elseif($item->kind==='export')
                @if(now()->lt($item->expires_at))
                    <a class="link" href="{{ route('data.download',$item->id) }}">Tải tệp JSON</a>
                @else
                    <small>Liên kết đã hết hạn</small>
                @endif
            @endif
        </article>
    @empty
        <p>Chưa có yêu cầu nào.</p>
    @endforelse
    {{ $requests->links() }}
</section>
@endsection
