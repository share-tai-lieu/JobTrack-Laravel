@php
    $job = $task['app'];
    $deadline = $task['deadline'];
    $sameDay = $deadline?->isSameDay($today);
    $overdue = $deadline?->lt($today);
@endphp
<div class="dash-task">
    <a class="dash-job" href="{{ route('applications.show',$job) }}">
        @foreach($task['labels'] as $label)<strong>{{ $label }}</strong>@endforeach
        <span>{{ $job->company }}</span>
    </a>
    @if($deadline)
        <time class="dash-deadline {{ $overdue ? 'is-overdue' : ($sameDay ? 'is-today' : '') }}" datetime="{{ $deadline->toIso8601String() }}">
            <i data-lucide="clock-3" aria-hidden="true"></i>
            {{ $overdue ? 'Quá hạn · ' : ($sameDay ? 'Hôm nay · ' : '') }}{{ $deadline->format($sameDay ? 'H:i' : 'd/m/Y') }}
        </time>
    @else
        <span class="dash-deadline">Chưa đặt hạn</span>
    @endif
    <a class="dash-edit" href="{{ route('applications.edit',$job) }}#next_action" aria-label="Sửa việc tại {{ $job->company }}" title="Cập nhật việc cần làm"><i data-lucide="pencil" aria-hidden="true"></i></a>
</div>
