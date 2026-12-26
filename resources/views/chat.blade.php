@extends('layouts.app')
@section('title','Hỏi nhanh dữ liệu')
@section('subtitle','Xem lịch hôm nay, lịch ngày mai, số hồ sơ đã nộp hoặc đang theo dõi.')
@section('content')
<section class="mx-auto max-w-3xl flow">
    <form class="card flow" action="{{ route('chat.ask') }}" method="post">@csrf
        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
        <x-field name="question" label="Câu hỏi của bạn" maxlength="500" required placeholder="Ngày mai tôi có lịch phỏng vấn nào?"/>
        @if(App\Services\Assistant::enabled())
            <label><input type="checkbox" name="consent" value="1"> Gửi riêng câu hỏi cho AI để phân loại (1 lượt). Số liệu do JobTrack tính.</label>
        @else
            <p class="muted">Chế độ tra cứu theo từ khóa. Câu hỏi được xử lý trong JobTrack.</p>
        @endif
        <div class="actions"><button class="btn">Tra cứu</button><a class="link" href="/calendar">Lịch phỏng vấn</a><a class="link" href="/applications">Hồ sơ</a></div>
    </form>
    @if($messages->isNotEmpty())
        <form method="post" action="{{ route('chat.clear') }}" data-confirm="Xóa lịch sử phiên này?">@csrf @method('DELETE')<button class="link">Xóa lịch sử phiên này</button></form>
    @endif
    @foreach($messages as $message)
        <article class="card flow">
            <small>{{ Carbon\Carbon::parse($message->created_at)->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</small>
            <h2>{{ $message->question }}</h2>
            <p class="whitespace-pre-line">{{ $message->answer }}</p>
            <a class="link" href="{{ $message->destination }}">Xem dữ liệu hiện tại</a>
        </article>
    @endforeach
</section>
@endsection
