@extends('layouts.app')
@section('title',$app->exists?'Cập nhật hồ sơ':'Thêm hồ sơ')
@section('subtitle','Các trường có dấu * là bắt buộc. Múi giờ của bạn · '.auth()->user()->timezone)
@section('content')
@php($cancel=$app->exists?route('applications.show',$app):route('applications.index',session('jobs_filters',[])))
<form class="flow" method="post" data-draft action="{{ $app->exists?route('applications.update',$app):route('applications.store') }}">
    @if(!$app->exists && $app->url)
        <p class="notice"><i data-lucide="globe"></i>
            @if($app->job_description)
                Đã điền từ bản tóm tắt TopCV. Hạn nộp tạm đặt lúc 23:59 giờ Việt Nam. Hãy kiểm tra trước khi lưu.
            @else
                Tin này chưa có bản tóm tắt. Đường dẫn đã được điền, bạn hãy bổ sung công ty, vị trí và JD.
            @endif
        </p>
    @endif
    <x-receipt :version="$app->version"/>
    @if($app->exists) @method('PUT') @endif
    <section class="card flow">
        <h2><i data-lucide="briefcase-business"></i> Thông tin ứng tuyển</h2>
        <div class="fields">
            <x-field name="company" label="Công ty" placeholder="Ví dụ Mây Studio" :value="$app->company" maxlength="250" required/>
            <x-field name="position" label="Vị trí" placeholder="Ví dụ Frontend Developer" :value="$app->position" maxlength="250" required/>
            <x-field name="status" label="Trạng thái" :options="$app->options()" :value="$app->status" required/>
            @if($app->applied_at)
                <div class="field"><label>Ngày nộp</label><b>{{ $app->applied_at->format('d/m/Y') }}</b></div>
            @else
                <x-field name="applied_at" type="date" label="Ngày nộp" :max="now(auth()->user()->timezone)->toDateString()" hint="Bắt buộc khi chuyển sang Đã nộp hoặc vòng sau."/>
            @endif
            <x-field name="url" label="Đường dẫn tin tuyển dụng" type="url" placeholder="https://…" :value="$app->url"/>
            <x-field name="source" label="Nguồn tuyển dụng" placeholder="TopCV, LinkedIn…" :value="$app->source"/>
            <x-field name="job_code" label="Mã tin" :value="$app->job_code"/>
            <x-field name="deadline_at" type="datetime-local" label="Hạn nộp" :value="$app->deadline_at?->tz(auth()->user()->timezone)->format('Y-m-d\TH:i')"/>
        </div>
        <label class="check"><input type="checkbox" name="response" value="1" @checked(old('response'))> Ghi nhận một phản hồi mới của nhà tuyển dụng</label>
        @if($app->exists)
            @php($future=$app->interviews()->where('status','Scheduled')->where('starts_at','>',now())->get())
            @if($future->isNotEmpty())
                <div class="alert">
                    @foreach($future as $item)<p>{{ $item->title }} · {{ $item->starts_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</p>@endforeach
                    <label class="check"><input type="checkbox" name="cancel_interviews" value="1"> Đồng ý hủy các lịch trên nếu kết thúc hồ sơ</label>
                </div>
            @endif
        @endif
    </section>
    <section class="card flow">
        <h2><i data-lucide="list-checks"></i> Việc cần làm</h2>
        <div class="fields">
            <x-field name="next_action" label="Bước tiếp theo" placeholder="Ví dụ Chuẩn bị portfolio" :value="$app->next_action"/>
            <x-field name="next_action_at" label="Thời hạn" type="datetime-local" :value="$app->next_action_at?->tz(auth()->user()->timezone)->format('Y-m-d\TH:i')"/>
            <x-field name="notes" class="wide" label="Ghi chú" type="textarea" rows="3" :value="$app->notes"/>
        </div>
    </section>
    <details class="card" @if($errors->any() || (!$app->exists && $app->url)) open @endif>
        <summary>Chi tiết công việc và mức lương</summary>
        <div class="fields mt-5">
            <x-field name="location" label="Địa điểm" :value="$app->location"/>
            <x-field name="work_mode" label="Cách làm việc" :options="[''=>'Chưa rõ','Remote'=>'Từ xa','Hybrid'=>'Kết hợp','On-site'=>'Tại văn phòng']" :value="$app->work_mode"/>
            <x-field name="job_description" class="wide" label="Mô tả công việc (JD)" type="textarea" rows="5" :value="$app->job_description"/>
            <x-field name="salary_text" class="wide" label="Mức lương ghi trên tin" :value="$app->salary_text"/>
            <x-field name="salary_min" label="Lương tối thiểu" type="number" min="0" step=".01" :value="$app->salary_min"/>
            <x-field name="salary_max" label="Lương tối đa" type="number" min="0" step=".01" :value="$app->salary_max"/>
            <x-field name="currency" label="Tiền tệ" :options="[''=>'Chưa đặt','VND'=>'VND','USD'=>'USD']" :value="$app->currency"/>
            <x-field name="period" label="Kỳ lương" :options="[''=>'Chưa đặt','month'=>'Tháng','year'=>'Năm','hour'=>'Giờ']" :value="$app->period"/>
        </div>
    </details>
    <div class="actions justify-end"><a class="btn ghost" href="{{ $cancel }}">Hủy</a><button class="btn"><i data-lucide="check"></i>Lưu hồ sơ</button></div>
</form>
@endsection
