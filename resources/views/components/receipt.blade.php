@props(['version'=>null])
@csrf
<input type="hidden" name="request_key" value="{{ Str::uuid() }}">
@if($version !== null)<input type="hidden" name="version" value="{{ $version }}">@endif
