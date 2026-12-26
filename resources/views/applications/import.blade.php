@extends('layouts.app')
@section('title','Nhập hồ sơ từ CSV')
@section('subtitle','Xem trước và chọn hồ sơ cần lưu. Mỗi đợt nhập có hiệu lực trong 15 phút.')
@section('actions')
<a class="btn ghost" href="{{ route('applications.index') }}"><i data-lucide="arrow-left"></i>Về danh sách</a>
@endsection
@section('content')
@foreach(session('failures', []) as $line => $message)
    <p class="alert">Dòng {{ $line }} · {{ $message }}</p>
@endforeach
@isset($rows)
<form class="card flow" method="post" action="{{ route('applications.import.confirm') }}">
    @csrf
    <input type="hidden" name="batch" value="{{ $batch }}">
    <h2>{{ count($valid) }} / {{ count($rows) }} dòng hợp lệ</h2>
    <table class="w-full text-left">
        <thead><tr><th>Chọn</th><th>Dòng</th><th>Công ty</th><th>Vị trí</th><th>Nguồn</th><th>Trạng thái</th><th>Kết quả</th></tr></thead>
        <tbody>
        @foreach($rows as $line => $row)
            <tr class="border-t border-slate-200">
                <td class="py-3"><input type="checkbox" aria-label="Chọn dòng {{ $line }}" name="lines[]" value="{{ $line }}" @checked(isset($valid[$line])) @disabled(!isset($valid[$line]))></td>
                <td>{{ $line }}</td>
                @foreach(['company','position','source','status'] as $key)
                    <td class="max-w-52 wrap-anywhere pr-4">{{ $key === 'status' ? (\App\Models\Application::LABELS[$row[$key] ?? ''] ?? '—') : ($row[$key] ?? '—') }}</td>
                @endforeach
                <td @class(['text-red-700'=>isset($row['error']), 'text-green-700'=>!isset($row['error'])])>{{ $row['error'] ?? 'Hợp lệ' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="actions">
        <a class="btn ghost" href="{{ route('applications.import.index') }}">Chọn tệp khác</a>
        <button class="btn" @disabled(!$valid)>Lưu hồ sơ đã chọn</button>
    </div>
</form>
@else
<form class="card flow" enctype="multipart/form-data" method="post" action="{{ route('applications.import.preview') }}">
    @csrf
    <h2><i data-lucide="files"></i>Chọn tệp CSV UTF-8</h2>
    <p>Tệp có hàng tiêu đề, dùng dấu phẩy để phân cột. Tối đa 1 MB và 200 hồ sơ.</p>
    <p>Cột bắt buộc <strong>company, position</strong>. Nếu bỏ qua trạng thái, hồ sơ sẽ ở mục Đã lưu.</p>
    <p class="muted">Cột tùy chọn gồm source, job_code, url, location, job_description, notes, status, applied_at (YYYY-MM-DD), next_action và next_action_at (YYYY-MM-DDTHH:mm).</p>
    <div class="actions">
        <input required type="file" name="csv" aria-label="Tệp CSV" accept=".csv,text/csv">
        <button class="btn"><i data-lucide="eye"></i>Xem trước</button>
        <a class="link" download="jobtrack-mau.csv" href="data:text/csv;charset=utf-8,%EF%BB%BFcompany,position,source,job_code,url%0D%0ACompany,Designer,Website,101,https%3A%2F%2Fexample.com%2F101">Tải tệp mẫu</a>
    </div>
</form>
@endisset
@endsection
