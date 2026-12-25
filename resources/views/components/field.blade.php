@props(['name','label','type'=>'text','value'=>null,'options'=>null,'hint'=>null])
<div {{ $attributes->only('class')->class(['field']) }}>
    <label for="{{ $name }}">{{ $label }}@if($attributes->has('required')) <span aria-hidden="true">*</span>@endif</label>
    @php($props=$attributes->except('class')->merge(['id'=>$name,'name'=>$name,'aria-invalid'=>$errors->has($name)?'true':'false','aria-describedby'=>$errors->has($name)?$name.'-error':null]))
    @if($options !== null)
        <select {{ $props }}>@foreach($options as $key=>$caption)<option value="{{ $key }}" @selected((string)old($name,$value)===(string)$key)>{{ $caption }}</option>@endforeach</select>
    @elseif($type==='textarea')
        <textarea {{ $props }}>{{ old($name,$value) }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $type==='password'?'':old($name,$value) }}" {{ $props }}>
    @endif
    @if($hint)<small>{{ $hint }}</small>@endif
    @error($name)<small id="{{ $name }}-error" class="error">{{ $message }}</small>@enderror
</div>
