@extends('layouts.app')
@section('title','Nhập từ link')
@section('subtitle','Dán đường dẫn tuyển dụng hoặc chọn một JD bên dưới để điền hồ sơ. Bạn sẽ được xem lại trước khi lưu.')
@section('content')
<form class="jd-lookup" action="{{ route('applications.create') }}" method="get">
    <x-field name="listing_url" type="url" label="Đường dẫn tin tuyển dụng" placeholder="https://www.topcv.vn/viec-lam/…" maxlength="2048" required/>
    <button class="btn"><i data-lucide="globe"></i>Nhập từ link</button>
</form>
<p class="jd-note">JobTrack tự điền nội dung của {{ count($listings) }} tin TopCV dưới đây. Với tin khác, bạn có thể lưu đường dẫn và nhập JD thủ công.</p>
<section class="jd-list">
    <header class="spread"><h2>JD thực tế từ TopCV</h2><small>Đối chiếu ngày {{ \Illuminate\Support\Carbon::parse(config('job_listings.checked_on'))->format('d/m/Y') }}</small></header>
    @foreach($listings as $code => $listing)
        @php
            $deadline = \Illuminate\Support\Carbon::parse($listing['deadline'],'Asia/Ho_Chi_Minh');
            $expired = $deadline->isBefore(today('Asia/Ho_Chi_Minh'));
        @endphp
        <article class="card jd-row">
            <span class="jd-icon"><i data-lucide="briefcase-business"></i></span>
            <div class="jd-content">
                <h3>{{ $listing['position'] }}</h3>
                <p>{{ $listing['company'] }}</p>
                <div class="jd-meta">
                    <span><i data-lucide="banknote"></i>{{ $listing['salary_text'] }}</span>
                    <span><i data-lucide="map-pin"></i>{{ $listing['location'] }}</span>
                    <span @class(['jd-expired'=>$expired])><i data-lucide="calendar-days"></i>{{ $expired ? 'Đã hết hạn' : 'Hạn nộp' }} {{ $deadline->format('d/m/Y') }}</span>
                </div>
                <p class="jd-description">{{ $listing['job_description'] }}</p>
                <a class="link" href="{{ $listing['url'] }}" target="_blank" rel="noopener noreferrer">Tin gốc TopCV · {{ $code }} <i data-lucide="arrow-up-right"></i></a>
            </div>
            @if(isset($saved[$code]))
                <a class="btn ghost" href="{{ route('applications.show',$saved[$code]) }}"><i data-lucide="check"></i>Xem hồ sơ</a>
            @else
                <a class="btn ghost" href="{{ route('applications.create',['listing_url'=>$listing['url']]) }}"><i data-lucide="plus"></i>Dùng JD này</a>
            @endif
        </article>
    @endforeach
</section>
@endsection
