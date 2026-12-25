@extends('layouts.app')
@section('title','Kho CV')
@section('subtitle','Mỗi lần chỉnh sửa tạo một phiên bản riêng. Bản đã gửi luôn được giữ lại.')
@section('actions')<a class="btn" href="{{ route('resumes.create') }}"><i data-lucide="plus"></i>Tạo CV</a>@endsection
@section('content')
@forelse($resumes as $resume)
<section class="card flow">
    <div class="spread">
        <h2>{{ $resume->name }} @if($resume->is_master)<span class="badge Applied">Bản chính</span>@elseif($resume->archived_at)<span class="badge Saved">Lưu trữ</span>@endif</h2>
        <div class="actions">
            @foreach($resume->archived_at?['restore'=>'Khôi phục']:($resume->is_master?['archive'=>'Lưu trữ']:['master'=>'Đặt làm chính','archive'=>'Lưu trữ']) as $action=>$label)
                <form action="{{ route('resumes.manage',$resume) }}" method="post"><x-receipt/>@method('PATCH')<input type="hidden" name="action" value="{{ $action }}"><button class="btn ghost">{{ $label }}</button></form>
            @endforeach
        </div>
    </div>
    <div>
    @foreach($resume->versions as $version)
        <a href="{{ route('versions.show',$version) }}" class="job"><span class="badge Applied">V{{ $version->number }}</span><div class="grow"><b>{{ $version->snapshot['title'] }}</b><small>{{ $version->created_at->tz(auth()->user()->timezone)->format('d/m/Y H:i') }}</small></div><i data-lucide="chevron-right"></i></a>
    @endforeach
    </div>
</section>
@empty<section class="card"><x-empty icon="files">Kho CV đang trống. Hãy tạo bản đầu tiên và chọn cho từng hồ sơ.</x-empty></section>@endforelse
@endsection
