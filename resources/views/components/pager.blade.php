@props(['rows'])
@if($rows->hasPages())
<div class="spread pager">
    @if(!$rows->onFirstPage())<a class="link" href="{{ $rows->previousPageUrl() }}">← Trang trước</a>@endif
    <span>Trang {{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
    @if($rows->hasMorePages())<a class="link" href="{{ $rows->nextPageUrl() }}">Trang sau →</a>@endif
</div>
@endif
