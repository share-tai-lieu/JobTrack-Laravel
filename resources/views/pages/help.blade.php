@extends('layouts.guest')
@section('title', 'Trợ giúp')
@section('content')
<section class="wrap faq">
    <h1 class="text-3xl font-bold mb-8">Trợ giúp</h1>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Bắt đầu theo dõi một công việc</h3><p>Mở Ứng tuyển, thêm công ty và vị trí rồi lưu. Chọn trạng thái Đã nộp sau khi bạn đã gửi hồ sơ trên trang tuyển dụng.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">So sánh CV với yêu cầu tuyển dụng</h3><p>Mở Đối chiếu CV & JD. Chọn CV và hồ sơ đã lưu hoặc dán mô tả công việc. Đọc lại các từ khóa còn thiếu trước khi sửa CV.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Tìm lại dữ liệu</h3><p>Mở Thùng rác để khôi phục hồ sơ. Để tải dữ liệu, mở Cài đặt tài khoản, xác minh email và chọn Xuất dữ liệu.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Quên mật khẩu</h3><p>Trên trang Đăng nhập, chọn Quên mật khẩu và nhập địa chỉ đã đăng ký. Bản chạy cục bộ cần được cấu hình gửi thư để nhận email.</p></article>
    <a class="link" href="{{ route('home') }}">Về trang chủ</a>
</section>
@endsection
