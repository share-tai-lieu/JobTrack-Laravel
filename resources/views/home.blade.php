@extends('layouts.guest')
@section('content')
<section class="wrap hero" id="overview">
    <div class="intro">
        <div class="eyebrow"><span></span> Dành cho người tìm việc</div>
        <h1>Mọi đơn ứng tuyển<br><em>trong tầm tay.<svg viewBox="0 0 345 19" fill="none" aria-hidden="true"><path d="M3 15 Q147 -5 341 11 Q199 7 66 17" fill="#bfd3ff"/></svg></em></h1>
        <p>Lưu tin tuyển dụng, theo dõi từng vòng phỏng vấn và xem lại đúng bản CV đã gửi cho mỗi công ty.</p>
        <div class="hero-actions">
            <a class="btn large" href="{{ auth()->check()?route('dashboard'):route('register') }}">{{ auth()->check()?'Vào ứng dụng':'Dùng thử miễn phí' }} <i data-lucide="arrow-right"></i></a>
            <a href="#steps" class="link muted">Cách sử dụng <i data-lucide="arrow-down"></i></a>
        </div>
        <div class="assurances"><span><i data-lucide="check"></i> Không cần thẻ</span><span><i data-lucide="check"></i> Không cần cài đặt</span></div>
    </div>
    <div class="scene" aria-label="Minh họa tổng quan ứng tuyển">
        <div class="scene-bg"></div>
        <svg class="flight" viewBox="0 0 558 448" fill="none" aria-hidden="true">
            <path d="M-4 108C16 20 150 5 133 52C112 101 59 -4 235 21S445 74 498 22" stroke="#97aaed" stroke-width="1.8" stroke-dasharray="5 6"/>
            <path d="m483 18 48-13-20 41-7-19-21-9Z" fill="#3157e0"/><path d="m504 27 27-22-23 30-4-8Z" fill="#829efb"/>
            <circle cx="495" cy="401" r="5" fill="#7193f6"/><path d="M70 392h16m-8-8v16" stroke="#7695ef" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <div class="sample">
            <div class="flex items-center justify-between"><b>Tổng quan ứng tuyển</b><small>Dữ liệu mẫu</small></div>
            <div class="sample-kpis">
                @foreach([['briefcase-business','Đã nộp','12'],['calendar-days','Phỏng vấn','4'],['badge-check','Nhận offer','2']] as [$icon,$label,$number])
                <div><i data-lucide="{{ $icon }}"></i><span>{{ $label }}</span><strong>{{ $number }}</strong></div>
                @endforeach
            </div>
            <b class="sample-caption">Hồ sơ gần đây</b>
            @foreach([['layers','Product Designer','Mây Studio','Phỏng vấn','Interview'],['zap','UI/UX Designer','Nova Tech','Đã nộp','Applied'],['box','Visual Designer','Lime Creative','Nhận offer','Offer']] as [$icon,$role,$company,$status,$key])
            <div class="sample-job">
                <span class="symbol {{ $key }}"><i data-lucide="{{ $icon }}"></i></span>
                <div><b>{{ $role }}</b><small>{{ $company }}</small></div>
                <span class="badge {{ $key }}">{{ $status }}</span>
            </div>
            @endforeach
        </div>
        <div class="sample-event"><span class="day"><b>16</b>THG 6</span><div><strong>Phỏng vấn cùng Mây Studio</strong><small>09:00 – 10:00 · Trực tuyến</small></div><i data-lucide="bell-ring"></i></div>
    </div>
</section>
<section id="steps"><div class="wrap">
    <div class="eyebrow">Cách sử dụng</div>
    <h2>Ba bước để theo sát từng cơ hội</h2>
    <div class="steps">
        @foreach([['bookmark-plus','Lưu vị trí yêu thích','Ghi lại công ty, vị trí, nguồn tin và hạn nộp ngay khi bạn tìm thấy công việc phù hợp.'],['files','Ghi nhận CV đã gửi','Chọn phiên bản CV cho từng vị trí. Khi sửa CV, bạn vẫn xem lại được đúng bản đã gửi.'],['calendar-check','Theo dõi kết quả','Sắp xếp lịch phỏng vấn, cập nhật phản hồi và xem nguồn nào mang lại nhiều cơ hội.']] as [$icon,$title,$copy])
        <article><span><i data-lucide="{{ $icon }}"></i></span><h3>{{ $title }}</h3><p>{{ $copy }}</p></article>
        @endforeach
    </div>
</div></section>
<section class="wrap faq" id="faq">
    <h2>Câu hỏi thường gặp</h2>
    <details><summary>JobTrack có tự lấy tin từ các trang tuyển dụng không?</summary><p>Trong mục Nhập từ link, JobTrack tự điền những tin TopCV đã có bản tóm tắt. Với tin khác, bạn dán liên kết rồi bổ sung thông tin. JobTrack không đăng nhập vào trang tuyển dụng hay nộp hồ sơ thay bạn.</p></details>
    <details><summary>Tôi có phải trả phí để bắt đầu?</summary><p>Bạn có thể tạo tài khoản, lưu hồ sơ, lập lịch phỏng vấn và quản lý CV miễn phí. Bản dùng thử này chưa mở bán gói Pro.</p></details>
    <details><summary>Tôi có thể khôi phục hồ sơ đã xóa không?</summary><p>Mở Thùng rác trên thanh điều hướng rồi chọn Khôi phục. Lịch và phiên bản CV liên quan vẫn được giữ lại.</p></details>
</section>
<footer class="wrap flex items-center justify-between"><x-brand/><a class="link" href="/privacy">Quyền riêng tư</a><a class="link" href="/terms">Điều khoản</a><a class="link" href="#overview">Về đầu trang <i data-lucide="arrow-up"></i></a></footer>
@endsection
