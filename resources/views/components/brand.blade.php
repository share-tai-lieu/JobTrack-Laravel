<a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="brand" aria-label="JobTrack">
    <img src="{{ asset('jobtrack.png') }}" alt="" width="34" height="34">
    <span>JobTrack</span>
</a>
