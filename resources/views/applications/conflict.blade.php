@extends('layouts.app')
@section('title','Hồ sơ đã thay đổi')
@section('subtitle','Một cửa sổ khác đã lưu thay đổi. Hãy đối chiếu nội dung trước khi cập nhật lại.')
@section('content')
<div class="card flow">
@foreach(['company'=>'Công ty','position'=>'Vị trí','status'=>'Trạng thái','source'=>'Nguồn','job_code'=>'Mã tin','url'=>'Liên kết','notes'=>'Ghi chú','job_description'=>'Mô tả','next_action'=>'Việc tiếp theo','location'=>'Địa điểm','work_mode'=>'Kiểu làm việc','salary_min'=>'Lương từ','salary_max'=>'Lương đến','salary_text'=>'Mức lương','currency'=>'Tiền tệ','period'=>'Kỳ lương','deadline_at'=>'Hạn nộp','applied_at'=>'Ngày nộp','next_action_at'=>'Hạn hành động'] as $key=>$label)
@if(array_key_exists($key,$draft) && (string)$app->$key!==(string)$draft[$key])
<h3>{{ $label }}</h3>
<div class="fields"><div><b>Bản bạn nhập</b><p>{{ $draft[$key]??'—' }}</p></div><div><b>Bản mới nhất</b><p>{{ $app->$key??'—' }}</p></div></div>
@endif
@endforeach
<a class="link" href="{{ route('applications.edit',$app) }}">Mở bản mới nhất</a>
</div>
@endsection
