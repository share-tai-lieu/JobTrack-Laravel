@extends('layouts.app')
@section('title','Đối chiếu CV & JD')
@section('customHeader','yes')
@section('content')
@php
    $selected = $saved ? $version : ($version ?? $versions->first());
@endphp
<section class="optimizer">
    <h1>Đối chiếu CV &amp; JD</h1>
    <div class="opt-row opt-intro">
        <span>Chọn hồ sơ hoặc dán JD để đối chiếu.</span>
        <button type="button" id="sample">Dùng mẫu</button>
    </div>
    <form method="post" action="{{ route('optimizations.store') }}" id="compare" data-draft>
        @csrf
        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
        <div class="opt-pair">
            <section>
                <header class="opt-row">
                    <h2><i data-lucide="file-text"></i>CV của bạn</h2>
                    <button type="button" id="upload" title="Tệp TXT hoặc Markdown, tối đa 200 KB"><i data-lucide="upload"></i>Tải lên</button>
                    <input hidden type="file" id="cv-file" accept=".txt,.md,text/plain,text/markdown">
                </header>
                <div class="opt-select">
                    <select name="version" id="version" aria-label="Phiên bản CV">
                        <option value="">Nhập nội dung CV</option>
                        @foreach($versions as $item)
                            <option value="{{ $item->id }}" @selected(old('version',$selected?->id)===$item->id)>{{ $item->resume->name }}{{ $item->number > 1 ? ' · V'.$item->number : '' }}</option>
                        @endforeach
                    </select><i data-lucide="chevron-down"></i>
                </div>
                <textarea required name="cv" id="cv" maxlength="50000" aria-label="Nội dung CV" placeholder="Dán nội dung CV hoặc tải tệp TXT, Markdown lên…" data-cv-text>{{ old('cv',$saved?->cv) }}</textarea>
            </section>
            <section>
                <header class="opt-row">
                    <h2><i data-lucide="briefcase-business"></i>Mô tả công việc</h2>
                    <button type="button" id="paste"><i data-lucide="pencil"></i>Dán JD</button>
                </header>
                <div class="opt-select">
                    <select name="job" id="job" aria-label="Hồ sơ ứng tuyển">
                        <option value="">Chọn hồ sơ ứng tuyển</option>
                        @foreach($jobs as $item)
                            <option value="{{ $item->id }}" @selected(old('job',$job?->id)===$item->id)>{{ $item->position }} · {{ $item->company }}</option>
                        @endforeach
                    </select><i data-lucide="chevron-down"></i>
                </div>
                <textarea name="jd" id="jd" maxlength="50000" aria-label="Nội dung JD" placeholder="Dán mô tả công việc vào đây…" data-jd-text>{{ old('jd',$saved ? $saved->jd : $job?->job_description) }}</textarea>
                <input id="target" name="target" maxlength="500" aria-label="Vị trí và công ty" placeholder="Vị trí &amp; công ty" value="{{ old('target',$saved?->target) }}">
            </section>
        </div>
        <div class="opt-row opt-footer">
            <button type="button" id="match" aria-expanded="false" aria-controls="matches">Đối chiếu theo từ khóa</button>
            <button class="btn ghost" id="save" disabled><i data-lucide="save"></i>Lưu nháp</button>
            <button class="btn" type="button" id="preview"><i data-lucide="eye"></i>Xem &amp; xuất</button>
        </div>
        <p id="opt-message" role="status"></p>
        <section id="matches" class="card flow" hidden>
            <x-field name="keywords" label="Từ khóa cần kiểm tra, phân cách bằng dấu phẩy" maxlength="1000" placeholder="React, SQL, quản lý nhóm" :value="$saved?->keywords"/>
            <div aria-live="polite"></div>
            <small>Chỉ tìm cụm từ trong văn bản. Từ khóa còn thiếu không được tự thêm vào CV.</small>
        </section>
    </form>
    @if($saved?->proposals)
        <section class="card flow" id="suggestions">
            <h2>Từ khóa gợi ý từ JD đã lưu</h2>
            <div class="actions">
                @foreach(json_decode($saved->proposals) as $term)
                    <label><input type="checkbox" checked value="{{ $term }}"> {{ $term }}</label>
                @endforeach
            </div>
            <button class="btn ghost" type="button" id="use-terms">Đối chiếu từ đã chọn</button>
        </section>
    @elseif($saved?->jd && App\Services\Assistant::enabled())
        <form action="{{ route('optimizations.suggest',$saved->id) }}" class="card flow" method="post">@csrf
            <label><input name="consent" type="checkbox" required value="1"> Tôi đồng ý gửi nội dung JD của bản nháp đã lưu cho AI để chọn từ khóa (1 lượt). CV không được gửi.</label>
            <button class="btn ghost">Gợi ý từ khóa</button>
        </form>
    @endif
    @if($saved && $version)
        @if($saved->output_version_id)
            <a class="link" href="{{ route('versions.show',$saved->output_version_id) }}">Mở phiên bản đã tạo</a>
        @else
            <details class="card"><summary>Chỉnh phần giới thiệu của CV gốc và tạo phiên bản mới</summary>
                <form class="flow" method="post" action="{{ route('optimizations.apply',$saved->id) }}">@csrf
                    <p>Chỉ thay phần giới thiệu của V{{ $version->number }}. Các mục khác giữ nguyên như bản gốc.</p>
                    <label class="field">Giới thiệu<textarea name="summary" required maxlength="5000" rows="5">{{ old('summary',$version->snapshot['summary'] ?? '') }}</textarea></label>
                    <button class="btn">Xác nhận tạo phiên bản</button>
                </form>
            </details>
        @endif
    @endif
    @if($history->isNotEmpty())
        <details class="opt-history"><summary>Bản nháp gần đây</summary>
        @foreach($history as $row)
            <a class="link" href="{{ route('optimizations.show',$row->id) }}">{{ $row->target ?: 'CV · '.Str::limit($row->cv,48) }} · {{ Carbon\Carbon::parse($row->created_at)->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</a>
        @endforeach
        </details>
    @endif
    <article id="print-cv"></article>
    <dialog id="export" class="card flow" aria-label="Xem và xuất CV">
        <header class="opt-row"><h2>Xem trước CV</h2><button type="button" aria-label="Đóng" id="dismiss"><i data-lucide="x"></i></button></header>
        <article></article>
        <footer class="actions"><button type="button" class="btn ghost" id="download">Tải TXT</button><button type="button" class="btn" data-print>In / Lưu PDF</button></footer>
    </dialog>
    <script type="application/json" id="opt-data">{!! Illuminate\Support\Js::encode([$versions->keyBy('id'),$jobs->keyBy('id'),(bool) $saved], JSON_UNESCAPED_UNICODE) !!}</script>
</section>
@endsection
