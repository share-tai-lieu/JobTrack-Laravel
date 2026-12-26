@extends('layouts.guest')
@section('title', 'Điều khoản dùng thử')
@section('content')
<section class="wrap faq">
    <h1 class="text-3xl font-bold mb-8">Điều khoản dùng thử</h1>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Phạm vi sử dụng</h3><p>JobTrack giúp bạn tổ chức quá trình tìm việc. Bạn chịu trách nhiệm kiểm tra tin và nộp hồ sơ tại nơi tuyển dụng. Kết quả đối chiếu từ khóa không dự đoán khả năng trúng tuyển.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Nội dung bạn nhập</h3><p>Chỉ sử dụng dữ liệu bạn có quyền cung cấp. Hãy sử dụng dữ liệu mẫu trong thời gian thử nghiệm và lưu bản sao CV ở nơi riêng.</p></article>
    <article class="border-t py-5"><h3 class="text-lg font-semibold">Giao dịch thử</h3><p>Tính năng nâng cấp chỉ phục vụ kiểm thử. Không chuyển tiền hoặc cung cấp thông tin ngân hàng.</p></article>
    <a class="link" href="{{ route('home') }}">Về trang chủ</a>
</section>
@endsection
