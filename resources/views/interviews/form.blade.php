@php($meeting=$meeting??null)
<form method="post" class="card flow" data-draft action="{{ $meeting?route('interviews.update',$meeting):route('interviews.store') }}">
    <x-receipt :version="$meeting?->version"/>
    @if($meeting)
        @method('PUT')
        <input type="hidden" name="application_id" value="{{ $meeting->application_id }}">
        <x-field name="status" label="Trạng thái" :options="$meeting::LABELS" :value="$meeting->status" required/>
    @else
        <h2>Đặt lịch phỏng vấn</h2>
        <input type="hidden" name="status" value="Scheduled">
        <x-field name="application_id" label="Hồ sơ" :options="$jobs->mapWithKeys(fn($job)=>[$job->id=>$job->company.' · '.$job->position])" :value="request('job')" required/>
    @endif
    <x-field name="title" label="Tên vòng" placeholder="Ví dụ Vòng kỹ thuật" :value="$meeting?->title" required/>
    <x-field name="starts_at" label="Giờ bắt đầu tại nơi hẹn" type="datetime-local" :value="$meeting?->starts_at->tz($meeting->timezone)->format('Y-m-d\TH:i')" required/>
    <x-field name="timezone" label="Múi giờ nơi hẹn" :options="['Asia/Ho_Chi_Minh'=>'Việt Nam (UTC+7)','Asia/Bangkok'=>'Bangkok (UTC+7)','Asia/Singapore'=>'Singapore (UTC+8)','Asia/Tokyo'=>'Tokyo (UTC+9)','Asia/Seoul'=>'Seoul (UTC+9)','UTC'=>'UTC'] + collect(DateTimeZone::listIdentifiers())->mapWithKeys(fn($tz)=>[$tz=>$tz])->all()" :value="$meeting?->timezone ?? auth()->user()->timezone" required/>
    @if($errors->has('fold') || old('fold'))
        <x-field name="fold" label="Giờ bị lặp khi đổi múi giờ" :options="[''=>'Chọn lần','first'=>'Lần đầu (trước khi đổi giờ)','second'=>'Lần sau (sau khi đổi giờ)']" required/>
    @endif
    <div class="fields">
        <x-field name="duration_minutes" label="Số phút" type="number" min="1" max="1440" :value="$meeting?->duration_minutes??60" required/>
        <x-field name="format" label="Hình thức" :options="\App\Models\Interview::FORMATS" :value="$meeting?->format" required/>
    </div>
    <x-field name="location" label="Địa điểm hoặc liên kết" :value="$meeting?->location"/>
    <x-field name="preparation" label="Cần chuẩn bị" type="textarea" rows="2" :value="$meeting?->preparation"/>
    <x-field name="notes" label="Ghi chú" type="textarea" rows="2" :value="$meeting?->notes"/>
    @error('overlap')<label class="check"><input type="checkbox" name="overlap" value="1"> Vẫn lưu dù bị trùng giờ</label>@enderror
    <button class="btn">Lưu lịch</button>
</form>
