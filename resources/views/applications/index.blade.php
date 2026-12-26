@extends('layouts.app')
@section('title',$trash?'Thùng rác':'Hồ sơ ứng tuyển')
@section('customHeader','1')
@section('content')
@php
    $labels = \App\Models\Application::LABELS;
    $zone = auth()->user()->timezone;
    $pipeline = !$trash && ($filters['view']??null)==='pipeline';
    $path = url()->current();
    $url = fn($changes=[]) => url()->query($path, array_filter(array_replace($filters, $changes), fn($v)=>filled($v)));
    $active = array_filter(Arr::except($filters,['view','size','sort','attention']), fn($v)=>filled($v));
    $filterLabels = ['status'=>'Trạng thái','source'=>'Nguồn','company'=>'Công ty','location'=>'Địa điểm','work_mode'=>'Hình thức','from'=>'Nộp từ','to'=>'Nộp đến','metric'=>'Mốc','unknown'=>'Nguồn','q'=>'Tìm'];
    $display = ['status'=>$labels,'metric'=>\App\Services\Tracking::METRICS,'unknown'=>[1=>'Chưa xác định']];
@endphp
<section class="app-listing" aria-label="@yield('title')">
    <header class="ap-heading">
        <h1>@yield('title') <small role="status">{{ $jobs->total() }}{{ $all!==$jobs->total()?' / '.$all:'' }}</small></h1>
        @if($trash)
            <a class="ap-button" href="{{ route('applications.index',session('jobs_filters',[])) }}"><i data-lucide="arrow-left"></i>Về danh sách</a>
        @else
            <details class="ap-more">
                <summary class="ap-button" aria-label="Thao tác khác"><i data-lucide="ellipsis"></i></summary>
                <div>
                    <a href="{{ route('applications.import.index') }}"><i data-lucide="files"></i>Nhập CSV</a>
                    <a href="{{ route('analytics') }}"><i data-lucide="chart-no-axes-combined"></i>Phân tích ứng tuyển</a>
                    <a href="{{ route('jobs.index') }}"><i data-lucide="globe"></i>JD thực tế</a>
                    <a href="{{ route('applications.trash') }}"><i data-lucide="trash-2"></i>Thùng rác</a>
                </div>
            </details>
            <a class="ap-button ap-primary" aria-label="Thêm hồ sơ" href="{{ route('applications.create') }}"><i data-lucide="plus"></i><span>Thêm hồ sơ</span></a>
        @endif
    </header>

    @unless($trash)
    <nav class="ap-views" aria-label="Kiểu hiển thị hồ sơ">
        <a href="{{ $url(['view'=>null]) }}" @if(!$pipeline) aria-current="page" @endif><i data-lucide="list"></i>Danh sách</a>
        <a href="{{ $url(['view'=>'pipeline']) }}" @if($pipeline) aria-current="page" @endif><i data-lucide="columns-3"></i>Pipeline</a>
        <a class="ap-import" href="{{ route('jobs.index') }}" title="Xem JD thực tế và lưu tin tuyển dụng"><i data-lucide="globe"></i>Nhập từ link</a>
    </nav>
    @endunless

    <form class="ap-controls" method="get" id="application-filters">
        @foreach(Arr::only($filters,['view','attention','metric','unknown']) as $key=>$v)
            @if(filled($v))<input type="hidden" name="{{ $key }}" value="{{ $v }}">@endif
        @endforeach
        <div class="ap-search">
            <button type="submit" aria-label="Lọc hồ sơ" title="Lọc hồ sơ"><i data-lucide="search"></i></button>
            <input name="q" type="search" aria-label="Tìm công ty hoặc vị trí" maxlength="250" placeholder="Tìm công ty hoặc vị trí…" value="{{ $filters['q']??'' }}">
        </div>
        <details class="ap-filters" @if($errors->any()) open @endif>
            <summary class="ap-button"><i data-lucide="sliders-horizontal"></i>Bộ lọc{{ count(Arr::except($active,'q'))?' ('.count(Arr::except($active,'q')).')':'' }}</summary>
            <div class="ap-filter-sheet">
                <x-field name="status" label="Trạng thái" :options="[''=>'Tất cả']+$labels" :value="$filters['status']??null"/>
                @foreach($options as $name=>$choices)
                    @php
                        $choices=$choices->merge([$filters[$name]??null])->filter(fn($v)=>filled($v))->unique();
                    @endphp
                    <x-field :name="$name" :label="$filterLabels[$name]" :options="[''=>'Tất cả']+$choices->mapWithKeys(fn($v)=>[$v=>$v])->all()" :value="$filters[$name]??null"/>
                @endforeach
                <x-field name="work_mode" label="Hình thức" :options="[''=>'Tất cả','Remote'=>'Từ xa','Hybrid'=>'Kết hợp','On-site'=>'Tại văn phòng']" :value="$filters['work_mode']??null"/>
                <x-field name="from" label="Nộp từ" type="date" :value="$filters['from']??null"/>
                <x-field name="to" label="Nộp đến" type="date" :value="$filters['to']??null"/>
                <button class="ap-button ap-primary" type="submit">Áp dụng</button>
            </div>
        </details>
        <select name="sort" id="sort" aria-label="Sắp xếp" data-submit-change>
            @foreach(['created_at'=>'Mới tạo nhất','updated_at'=>'Mới cập nhật','applied_at'=>'Ngày nộp mới nhất','deadline_at'=>'Gần hạn nộp'] as $key=>$label)
                <option value="{{ $key }}" @selected(($filters['sort']??'created_at')===$key)>{{ $label }}</option>
            @endforeach
        </select>
        @if($attention || !empty($filters['attention']) || $active)
        <div class="ap-tags">
            @if($attention || !empty($filters['attention']))
                <a href="{{ $url(['attention'=>empty($filters['attention'])?1:null]) }}" @if(!empty($filters['attention'])) aria-current="true" @endif>Cần liên hệ lại · {{ $attention }}</a>
            @endif
            @foreach($active as $key=>$value)
                <a href="{{ $url([$key=>null]) }}">{{ $filterLabels[$key] }} · {{ $display[$key][$value]??$value }} <i data-lucide="x"></i></a>
            @endforeach
            @if($active)<a href="{{ url()->query($path,Arr::only($filters,['view','size'])) }}">Xóa bộ lọc</a>@endif
        </div>
        @endif
    </form>

    @if($jobs->isEmpty())
        <div class="ap-empty">
            <x-empty :icon="$active?'search':($trash?'trash-2':'briefcase-business')">
                @if($active || !empty($filters['attention']))
                    <p>Không tìm thấy hồ sơ phù hợp.</p><a href="{{ $path }}" class="link">Xóa bộ lọc</a>
                @elseif($trash)
                    Thùng rác đang trống.
                @else
                    <p>Bạn chưa lưu hồ sơ nào.</p>
                    <a class="link" href="{{ route('jobs.index') }}">Xem JD thực tế <i data-lucide="arrow-right"></i></a>
                @endif
            </x-empty>
        </div>
    @elseif($pipeline)
        <div class="ap-pipeline" role="region" tabindex="0" aria-label="Hồ sơ theo trạng thái trên trang này">
            @foreach(['Đã lưu'=>['Saved'],'Đã nộp'=>['Applied'],'Phỏng vấn'=>['Screening','Interview'],'Offer'=>['Offer'],'Đã đóng'=>['Rejected','Withdrawn']] as $lane=>$keys)
                @continue(isset($filters['status'])&&!in_array($filters['status'],$keys,true))
                @php
                    $items=$jobs->getCollection()->whereIn('status',$keys);
                @endphp
                <section>
                    <h2>{{ $lane }} <small>{{ $items->count() }}</small></h2>
                    @forelse($items as $app)
                        <a href="{{ route('applications.show',$app) }}" data-open-job>
                            <span class="ap-status {{ $app->status }}">{{ $labels[$app->status] }}</span>
                            <strong>{{ $app->position }}</strong><span>{{ $app->company }}</span>
                            <small>{{ $app->next_action??'Chưa đặt bước tiếp theo' }}</small>
                        </a>
                    @empty <p>Chưa có hồ sơ</p> @endforelse
                </section>
            @endforeach
        </div>
    @else
        @unless($trash)
            <div class="ap-selection" hidden>
                <span aria-live="polite"></span>
                <button type="button" class="ap-button" data-download><i data-lucide="download"></i>Xuất CSV</button>
                <button type="button" class="ap-button" data-deselect>Bỏ chọn</button>
            </div>
        @endunless
        <div @class(['ap-table','ap-trash'=>$trash])>
            <div class="ap-grid ap-th">
                @unless($trash)<input type="checkbox" data-all aria-label="Chọn tất cả hồ sơ trên trang">@endunless
                <span></span><span>Vị trí / công ty</span><span>Trạng thái</span>
                <span class="ap-task">Bước tiếp theo</span><span class="ap-date">{{ $trash?'Ngày xóa':'Ngày nộp' }}</span>
            </div>
            <div role="list" aria-label="@yield('title')">
            @foreach($jobs as $app)
                @php
                    $due=$app->next_action_at?->tz($zone);
                    $date=$trash?$app->deleted_at->tz($zone)->format('d/m/Y'):($app->applied_at?->format('d/m/Y')??'Chưa nộp');
                    $target=$trash?null:route('applications.show',$app);
                @endphp
                <div class="ap-grid ap-row" role="listitem">
                    @unless($trash)
                        <input type="checkbox" aria-label="Chọn {{ $app->position }} tại {{ $app->company }}" data-select-job
                            value="{{ json_encode([$app->position,$app->company,$app->source,$app->location,$labels[$app->status],$app->next_action,$due?->format('d/m/Y H:i'),$date,$app->url]) }}">
                    @endunless
                    <span class="ap-mark" aria-hidden="true">{{ $app->companyInitials() }}</span>
                    <div class="ap-name">
                        @if($trash)<strong>{{ $app->position }}</strong>
                        @else<a href="{{ $target }}" data-open-job>{{ $app->position }}</a>@endif
                        <span>{{ $app->company }}{{ filled($app->location)?' · '.$app->location:(filled($app->source)?' · '.$app->source:'') }}</span>
                    </div>
                    <span class="ap-status {{ $app->status }}">{{ $app->status==='Offer'?'Offer':$labels[$app->status] }}</span>
                    <div class="ap-task">
                        {{ $app->next_action??'Chưa đặt bước tiếp theo' }}
                        @if($due)
                            <time datetime="{{ $due->toIso8601String() }}" @class(['ap-past'=>$due->isPast(),'ap-today'=>$due->isToday()&&!$due->isPast()])>
                                <i data-lucide="clock-3"></i>{{ $due->isPast()?'Quá hạn · ':'' }}{{ $due->isToday()?'Hôm nay · '.$due->format('H:i'):$due->format('d/m/Y') }}
                            </time>
                        @endif
                    </div>
                    <span class="ap-date">{{ $date }}</span>
                    @if($trash)
                        <form method="post" action="{{ route('applications.restore',$app) }}"><x-receipt :version="$app->version"/><button class="ap-open">Khôi phục</button></form>
                    @else
                        <a class="ap-open" href="{{ $target }}" data-open-job>Mở</a>
                    @endif
                </div>
            @endforeach
            </div>
        </div>
    @endif

    @if($jobs->isNotEmpty())
    <nav class="ap-page" aria-label="Phân trang hồ sơ">
        <select aria-label="Số hồ sơ mỗi trang" name="size" form="application-filters" data-submit-change>
            @foreach([10,20,50] as $n)<option value="{{ $n }}" @selected($jobs->perPage()===$n)>{{ $n }} hồ sơ / trang</option>@endforeach
        </select>
        <span>{{ $jobs->firstItem() }}–{{ $jobs->lastItem() }} trên {{ $jobs->total() }}</span>
        @if($jobs->hasPages())
        <div>
            @if($jobs->previousPageUrl())<a aria-label="Trang trước" href="{{ $jobs->previousPageUrl() }}"><i data-lucide="chevron-left"></i></a>@endif
            @for($n=max(1,$jobs->currentPage()-2);$n<=min($jobs->lastPage(),$jobs->currentPage()+2);$n++)
                <a href="{{ $jobs->url($n) }}" @if($jobs->currentPage()===$n) aria-current="page" @endif>{{ $n }}</a>
            @endfor
            @if($jobs->nextPageUrl())<a aria-label="Trang sau" href="{{ $jobs->nextPageUrl() }}"><i data-lucide="chevron-right"></i></a>@endif
        </div>
        @endif
    </nav>
    @endif
    <dialog class="ap-dialog" aria-labelledby="ap-job-heading"></dialog>
</section>
@endsection
