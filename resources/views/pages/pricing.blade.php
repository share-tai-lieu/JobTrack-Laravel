@extends('layouts.guest')
@section('title', 'Bảng giá dùng thử')
@section('content')
<section class="wrap faq">
    <h1 class="text-3xl font-bold mb-8">Bảng giá dùng thử</h1>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Free · 0 đồng</h3><p>Theo dõi ứng tuyển, sắp lịch phỏng vấn, quản lý phiên bản CV, đối chiếu từ khóa và xem thống kê. Bạn có thể xuất dữ liệu bất cứ lúc nào sau khi xác minh email.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Pro · Chỉ mô phỏng</h3><p>Đơn mẫu {{ number_format(config("commerce.amount"),0,",",".") }} đồng cho {{ config("commerce.days") }} ngày dùng để thử quy trình nâng cấp. Chưa mở bán, chưa công bố hạn mức AI và không tự động gia hạn. Vui lòng không chuyển tiền.</p></article>
    <a class="link" href="{{ route('home') }}">Về trang chủ</a>
</section>
@endsection
