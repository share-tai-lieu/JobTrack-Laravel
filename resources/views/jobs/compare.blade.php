@extends('layouts.app')
@section('title','Đối chiếu CV & JD')
@section('subtitle','Chọn hồ sơ và phiên bản CV của bạn để đọc song song. Từ khóa được so khớp ngay trên trình duyệt.')
@section('content')
<form class="jd-lookup" method="get">
    <div class="field">
        <label for="job">Hồ sơ ứng tuyển</label>
        <select id="job" name="job" required>
            <option value="">Chọn hồ sơ</option>
            @foreach($jobs as $item)
                <option value="{{ $item->id }}" @selected($job?->is($item))>{{ $item->position }} · {{ $item->company }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="version">Phiên bản CV</label>
        <select id="version" name="version" required>
            <option value="">Chọn CV</option>
            @foreach($versions as $item)
                <option value="{{ $item->id }}" @selected($version?->is($item))>{{ $item->resume->name }} · v{{ $item->number }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn" @disabled($jobs->isEmpty() || $versions->isEmpty())><i data-lucide="columns-2"></i>Đối chiếu</button>
</form>
<div class="jd-pair">
    <section class="card flow">
        <h2><i data-lucide="briefcase-business"></i>Mô tả công việc</h2>
        @if($job)
            <strong>{{ $job->position }} · {{ $job->company }}</strong>
            @if($job->job_description)
                <p class="jd-description" data-jd-text>{{ $job->job_description }}</p>
            @else
                <a class="link" href="{{ route('applications.edit',$job) }}#job_description">Bổ sung JD</a>
            @endif
        @else
            <p>Chọn một hồ sơ đã lưu hoặc <a class="link" href="{{ route('jobs.index') }}">xem JD thực tế từ TopCV</a>.</p>
        @endif
    </section>
    <section class="card flow">
        <h2><i data-lucide="file-text"></i>Nội dung CV</h2>
        @if($version)
            <div data-cv-text>
                @foreach(['title'=>'Vị trí','summary'=>'Giới thiệu','skills'=>'Kỹ năng','experience'=>'Kinh nghiệm','education'=>'Học vấn'] as $key=>$label)
                    @if(filled($version->snapshot[$key] ?? null))
                        <strong>{{ $label }}</strong>
                        <p class="jd-description">{{ $version->snapshot[$key] }}</p>
                    @endif
                @endforeach
            </div>
            <a class="link" href="{{ route('versions.show',$version) }}">Xem CV gốc</a>
        @else
            <p>Chọn một phiên bản trong kho hoặc <a class="link" href="{{ route('resumes.create') }}">tạo CV mới</a>.</p>
        @endif
    </section>
</div>
@if($job?->job_description && $version)
    <section class="card flow" data-keywords>
        <h2><i data-lucide="search"></i>Kiểm tra từ khóa trong JD</h2>
        <x-field name="keywords" label="Các kỹ năng, phân cách bằng dấu phẩy" maxlength="400" placeholder="Ví dụ Excel, kế toán, quản lý nhóm" :value="$version->snapshot['skills'] ?? ''"/>
        <div aria-live="polite"></div>
        <small>JobTrack tìm nguyên cụm từ, không phân biệt chữ hoa và chữ thường. Kết quả không đánh giá năng lực.</small>
    </section>
@endif
@endsection
