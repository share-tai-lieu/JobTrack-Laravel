@extends('layouts.app')
@section('title','Kho CV')
@section('customHeader','1')
@section('content')
@php
    $url = fn (array $changes) => route('resumes.index', array_merge($options, $changes));
@endphp
<div class="jt-section jt-library">
    <header class="sect-head">
        <div>
            <h1>Kho CV</h1>
            <p>Quản lý các phiên bản CV, xem trước nội dung và liên kết với từng hồ sơ ứng tuyển.</p>
        </div>
    </header>
    <div class="sect-tools sect-between library-tools">
        <div class="sect-tools library-filter">
            <form class="library-find" method="get">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="search" name="q" aria-label="Tìm kiếm CV" placeholder="Tìm tên CV, vị trí hoặc kỹ năng..." value="{{ $options['q']??'' }}">
                <button aria-label="Tìm kiếm" type="submit" class="sect-icon"><i data-lucide="search"></i></button>
            </form>
            <div class="sect-chips">
                @foreach(['all'=>'Tất cả ('.$total.')','master'=>'CV chính','linked'=>'Đang liên kết','archived'=>'Đã lưu trữ'] as $key=>$label)
                    <a href="{{ $url(['filter'=>$key]) }}" @if($filter===$key)aria-current="true"@endif>{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="sect-tools">
            <div class="sect-toggle">
                @foreach(['list'=>['list','Dạng danh sách'],'grid'=>['layout-grid','Dạng lưới']] as $key=>[$icon,$label])
                    <a aria-label="{{ $label }}" title="{{ $label }}" href="{{ $url(['mode'=>$key]) }}" @if($mode===$key)aria-current="true"@endif><i data-lucide="{{ $icon }}"></i></a>
                @endforeach
            </div>
            <a class="sect-btn primary" href="{{ route('resumes.create') }}"><i data-lucide="plus"></i>Tạo CV</a>
        </div>
    </div>
    <div @class(['sect-box'=>$mode==='list','library-grid'=>$mode==='grid'])>
        @if($mode==='list' && $versions->isNotEmpty())
            <div class="library-columns library-head"><span>Phiên bản CV</span><span>Quy mô</span><span>Hồ sơ liên kết</span><span>Cập nhật</span><span class="sr-only">Thao tác</span></div>
        @endif
        @forelse($versions as $version)
            @php
                $linked = $links->get($version->id,collect());
                $skills = preg_split('/[,;\n]+/u', $version->snapshot['skills']??'', -1, PREG_SPLIT_NO_EMPTY);
                $skillCount = count(array_filter(array_map('trim', $skills)));
                $length = mb_strlen($version->snapshot['summary']??'') + mb_strlen($version->snapshot['experience']??'');
                $name = $version->name.' · V'.$version->number;
            @endphp
            <article @class(['library-row','library-columns'=>$mode==='list','sect-box'=>$mode==='grid'])>
                <div class="library-main">
                    <span class="library-symbol"><i data-lucide="file-text"></i></span>
                    <div>
                        <div class="sect-tools"><a href="{{ route('versions.show',$version) }}">{{ $name }}</a>
                        @if($version->is_master)<span class="library-badge">CV chính</span>@elseif($version->archived_at)<span class="library-badge">Lưu trữ</span>@endif</div>
                        <small>{{ $version->snapshot['title'] }}</small>
                    </div>
                </div>
                @if($mode==='grid')<a class="library-excerpt" href="{{ route('versions.show',$version) }}">{{ $version->snapshot['summary'] }}</a>@endif
                <span class="library-size" title="Độ dài phần giới thiệu và kinh nghiệm">{{ $length }} ký tự · {{ $skillCount }} kỹ năng</span>
                <div class="library-links">
                @if($linked->isNotEmpty())
                    <details class="sect-popup">
                        <summary class="sect-action">{{ $linked->count() }} hồ sơ</summary>
                        <div>
                            @foreach($linked as $job)<a href="{{ route('applications.show',$job) }}">{{ $job->company }} · {{ $job->position }}</a>@endforeach
                        </div>
                    </details>
                @else <span aria-label="Chưa liên kết">—</span> @endif
                </div>
                <time datetime="{{ $version->created_at->toIso8601String() }}">{{ $version->created_at->tz(auth()->user()->timezone)->format('d/m/Y') }}</time>
                <div class="sect-tools library-actions">
                    @unless($version->archived_at)<a class="sect-btn compact" href="{{ route('versions.edit',$version) }}">Sửa</a>@endunless
                    <details class="sect-popup">
                        <summary class="sect-icon" aria-label="Thao tác cho {{ $name }}"><i data-lucide="ellipsis"></i></summary>
                        <div>
                            <a href="{{ route('versions.show',$version) }}"><i data-lucide="eye"></i>Xem và in CV</a>
                            @unless($version->archived_at)
                            <a href="{{ route('jobs.compare',['version'=>$version->id]) }}"><i data-lucide="file-text"></i>Đối chiếu CV & JD</a>
                            @endunless
                            @foreach($version->archived_at ? ['restore'=>['Khôi phục','archive-restore']] : ($version->is_master ? ['archive'=>['Lưu trữ CV','archive']] : ['master'=>['Đặt làm chính','star'],'archive'=>['Lưu trữ CV','archive']]) as $action=>[$label,$icon])
                            <form action="{{ route('resumes.manage',$version->resume_id) }}" method="post" @if($action==='archive') data-confirm="Lưu trữ CV này và tất cả phiên bản? Bạn vẫn có thể khôi phục sau." @endif>
                                <x-receipt/> @method('PATCH')
                                <input type="hidden" name="action" value="{{ $action }}">
                                <button><i data-lucide="{{ $icon }}"></i>{{ $label }}</button>
                            </form>
                            @endforeach
                        </div>
                    </details>
                </div>
            </article>
        @empty
            <x-empty icon="files">{{ $total?'Không tìm thấy CV phù hợp.':'Chưa có phiên bản CV nào. Tạo CV đầu tiên để bắt đầu.' }}</x-empty>
        @endforelse
        @if($versions->total())
            <footer class="sect-foot">
                <form class="sect-auto" method="get">
                    @foreach(Arr::except($options,['size']) as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                    <select name="size" aria-label="Số phiên bản mỗi trang">
                        @foreach([10,20,50] as $size)<option value="{{ $size }}" @selected($size===$versions->perPage())>{{ $size }} phiên bản / trang</option>@endforeach
                    </select>
                    <noscript><button>Áp dụng</button></noscript>
                </form>
                <span>{{ $versions->firstItem() }}–{{ $versions->lastItem() }} trên {{ $versions->total() }}</span>
                <x-pager :rows="$versions"/>
            </footer>
        @endif
    </div>
</div>
@endsection
