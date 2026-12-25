@props(['app','reasons'=>[]])
<a class="job" href="{{ route('applications.show',$app) }}">
    <span class="initial">{{ mb_strtoupper(mb_substr($app->company,0,1)) }}</span>
    <div class="grow"><b>{{ $app->position }}</b><small>{{ $app->company }}{{ $app->source?' · '.$app->source:'' }}</small>
    @foreach($reasons as $reason)<div class="reason">{{ $reason }}</div>@endforeach</div>
    <span class="badge {{ $app->status }}">{{ $app::LABELS[$app->status] }}</span>
    <i data-lucide="chevron-right"></i>
</a>
