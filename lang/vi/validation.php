<?php

return [
    'required' => 'Vui lòng nhập :attribute.',
    'required_with' => 'Vui lòng nhập :attribute.',
    'required_if' => 'Vui lòng nhập :attribute.',
    'string' => 'Vui lòng nhập văn bản.',
    'email' => 'Email không đúng định dạng.',
    'confirmed' => 'Mật khẩu xác nhận chưa khớp.',
    'date_format' => 'Ngày hoặc giờ không hợp lệ.',
    'before_or_equal' => 'Ngày nộp không được sau hôm nay.',
    'after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
    'url' => 'Vui lòng nhập đường dẫn bắt đầu bằng http:// hoặc https://.',
    'in' => 'Lựa chọn không hợp lệ.',
    'integer' => 'Vui lòng nhập số nguyên.',
    'numeric' => 'Vui lòng nhập số.',
    'decimal' => 'Vui lòng dùng tối đa hai chữ số thập phân.',
    'gte' => ['numeric' => 'Giá trị phải lớn hơn hoặc bằng mức tối thiểu.'],
    'uuid' => 'Mã không hợp lệ. Hãy tải lại trang.',
    'min' => ['string' => 'Cần ít nhất :min ký tự.', 'numeric' => 'Giá trị tối thiểu là :min.'],
    'max' => ['string' => 'Tối đa :max ký tự.', 'numeric' => 'Giá trị tối đa là :max.', 'file' => 'Tệp không được vượt quá :max KB.'],
    'attributes' => [
        'name' => 'tên', 'email' => 'email', 'password' => 'mật khẩu', 'company' => 'tên công ty', 'position' => 'vị trí',
        'title' => 'tiêu đề', 'status' => 'trạng thái', 'applied_at' => 'ngày nộp', 'starts_at' => 'giờ hẹn',
        'timezone' => 'múi giờ', 'duration_minutes' => 'thời lượng', 'format' => 'hình thức', 'currency' => 'tiền tệ',
        'period' => 'kỳ lương', 'next_action' => 'việc cần làm', 'request_key' => 'mã yêu cầu', 'summary' => 'tóm tắt',
        'resume_version_id' => 'phiên bản CV', 'application_id' => 'hồ sơ',
    ],
];
