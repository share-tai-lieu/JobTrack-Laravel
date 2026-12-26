@extends('layouts.guest')
@section('title', 'Quyền riêng tư')
@section('content')
<section class="wrap faq">
    <h1 class="text-3xl font-bold mb-8">Quyền riêng tư</h1>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Dữ liệu lưu trong bản thử nghiệm</h3><p>JobTrack lưu thông tin tài khoản, công việc, lịch, CV và nội dung bạn nhập để hiển thị lại khi đăng nhập. Chỉ dùng dữ liệu mẫu. Không nhập giấy tờ tùy thân hoặc thông tin nhạy cảm.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Đối chiếu và hỏi đáp</h3><p>Khi chọn lưu nháp, JobTrack lưu nội dung CV và JD. Tra cứu lưu câu hỏi và kết quả theo phiên tài khoản. Nếu bật AI và bạn đồng ý ở bước gửi, nhà cung cấp nhận phần JD đã lưu hoặc câu hỏi để chọn từ khóa hay phân loại yêu cầu. Số liệu do JobTrack tính.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Tải bản sao</h3><p>Sau khi xác minh email và nhập lại mật khẩu, bạn có 15 phút để tải tệp JSON. Tệp được tạo tại thời điểm tải.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Xóa tài khoản</h3><p>Tài khoản bị khóa khi gửi yêu cầu xóa. Khi quản trị viên phê duyệt, hồ sơ và CV bị xóa, thông tin nhận diện tài khoản được ẩn danh. Giao dịch và nhật ký quản trị được giữ lại. Thời hạn lưu bản sao lưu và nhật ký chưa được ấn định.</p></article>
    <a class="link" href="{{ route('home') }}">Về trang chủ</a>
</section>
@endsection
