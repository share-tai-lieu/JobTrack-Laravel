<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\ResumeVersion;
use App\Services\ApplicationWorkflow;
use App\Services\JobListings;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationWorkflow $workflow) {}

    public function index(Request $request)
    {
        $owner = $request->user();
        $trash = $request->routeIs('applications.trash');
        $filters = $this->filters($request) + $request->validate([
            'view' => 'nullable|in:list,pipeline',
            'size' => 'nullable|integer|in:10,20,50',
            'attention' => 'nullable|boolean',
            'company' => 'nullable|string|max:250',
            'location' => 'nullable|string|max:255',
            'work_mode' => 'nullable|in:Remote,Hybrid,On-site',
        ]);
        $sort = $filters['sort'] ?? 'created_at';
        $all = Tracking::filtered($owner, [], $trash)->count();
        $query = Tracking::filtered($owner, $filters, $trash);
        foreach (['company', 'location', 'work_mode'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
        $waiting = (clone $query)->where('status', 'Applied')
            ->where('applied_at', '<=', now($owner->timezone)->subDays(7)->toDateString())
            ->whereDoesntHave('effectiveEvents', fn ($events) => $events->where('kind', 'response_received'));
        $attention = $trash ? 0 : $waiting->count();
        if (! $trash && ! empty($filters['attention'])) {
            $query = $waiting;
        }
        $options = [];
        foreach (['company', 'location', 'source'] as $column) {
            $options[$column] = Tracking::filtered($owner, [], $trash)
                ->whereNotNull($column)->distinct()->orderBy($column)->pluck($column);
        }
        $jobs = $query
            ->orderByRaw($sort.($sort === 'deadline_at' ? ' asc' : ' desc').' nulls last')
            ->orderByDesc('id')->paginate((int) ($filters['size'] ?? 20))->withQueryString();
        if ($jobs->currentPage() > $jobs->lastPage()) {
            return redirect($jobs->url($jobs->lastPage()));
        }
        if (! $trash) {
            $request->session()->put('jobs_filters', [...$filters, 'page' => $jobs->currentPage()]);
        }

        return view('applications.index', compact('jobs', 'trash', 'filters', 'attention', 'all', 'options'));
    }

    public function create(Request $request, JobListings $listings)
    {
        $input = $request->validate(['listing_url' => 'sometimes|required|string|url:http,https|max:2048'], [
            'listing_url.url' => 'Hãy nhập đường dẫn bắt đầu bằng http:// hoặc https://.',
        ]);
        $draft = isset($input['listing_url']) ? $listings->draft($input['listing_url']) : [];

        return view('applications.form', ['app' => new Application(['status' => 'Saved', ...$draft])]);
    }

    public function correct(Request $request, string $application)
    {
        $this->workflow->correct($request->user(), $application, $request->validate([
            'request_key' => 'required|uuid', 'version' => 'required|integer', 'event' => 'required|uuid', 'reason' => 'required|string|max:500',
        ]));

        return to_route('applications.show', $application)->with('ok', 'Đã hiệu chỉnh lịch sử và cập nhật thống kê.');
    }

    public function show(Request $request, string $application)
    {
        $app = $request->user()->applications()->findOrFail($application);
        Gate::authorize('view', $app);
        $app->load(['events' => fn ($q) => $q->orderByDesc('seq'), 'interviews' => fn ($q) => $q->orderBy('starts_at'),
            'links' => fn ($q) => $q->with('resumeVersion.resume')->orderByDesc('linked_at')]);
        $versions = ResumeVersion::where('user_id', $request->user()->id)->whereHas('resume', fn ($q) => $q->whereNull('archived_at'))
            ->with('resume')->latest()->get();

        return view('applications.show', compact('app', 'versions'));
    }

    public function edit(Request $request, string $application)
    {
        $app = $request->user()->applications()->findOrFail($application);
        Gate::authorize('update', $app);

        return view('applications.form', compact('app'));
    }

    public function store(ApplicationRequest $request)
    {
        $id = $this->workflow->save($request->user(), $request->validated());

        return to_route('applications.show', $id)->with('ok', 'Đã thêm hồ sơ ứng tuyển.');
    }

    public function update(ApplicationRequest $request, string $application)
    {
        Gate::authorize('update', $request->user()->applications()->findOrFail($application));
        $id = $this->workflow->save($request->user(), $request->validated(), $application);

        return to_route('applications.show', $id)->with('ok', 'Đã lưu thay đổi.');
    }

    public function destroy(Request $request, string $application)
    {
        $this->workflow->trash($request->user(), $application, $request->validate(['request_key' => 'required|uuid', 'version' => 'required|integer|min:1']), false);

        return to_route('applications.index', session('jobs_filters', []))->with('ok', 'Đã chuyển hồ sơ vào thùng rác.');
    }

    public function restore(Request $request, string $application)
    {
        $this->workflow->trash($request->user(), $application, $request->validate(['request_key' => 'required|uuid', 'version' => 'required|integer|min:1']), true);

        return to_route('applications.show', $application)->with('ok', 'Đã khôi phục hồ sơ.');
    }

    public function dashboard(Request $request, JobListings $listings)
    {
        $owner = $request->user();
        $today = now($owner->timezone);
        $total = $owner->applications()->count();
        $submitted = Tracking::filtered($owner, ['metric' => 'submitted'])->count();
        $responses = Tracking::filtered($owner, ['metric' => 'response_received'])->count();
        $offers = Tracking::filtered($owner, ['metric' => 'Offer'])->count();
        $responseRate = $submitted ? str_replace('.', ',', (string) round(100 * $responses / $submitted, 1)).'%' : '—';

        $upcoming = Tracking::interviews($owner)->where('status', 'Scheduled')->where('starts_at', '>=', now());
        $upcomingCount = $upcoming->count();
        $next = $upcoming->orderBy('starts_at')->orderBy('id')->first();
        $recent = $owner->applications()->latest('created_at')->orderByDesc('id')->limit(4)->get();
        $date = now('Asia/Ho_Chi_Minh')->toDateString();
        $suggestions = $recent->isEmpty() && $date >= config('job_listings.checked_on')
            ? collect($listings->all())->where('deadline', '>=', $date)->take(3)
                ->map(fn ($listing) => new Application($listings->draft($listing['url'])))
            : collect();

        // Keep automatic reminders, then add planned tasks without duplicating their applications.
        $due = Tracking::actions($owner)->keyBy('app.id');
        $planned = $owner->applications()->whereIn('status', Application::ACTIVE)
            ->whereNotNull('next_action')->where(fn ($query) => $query->whereNull('next_action_at')->orWhere('next_action_at', '>', now()))
            ->oldest()->orderBy('id')->get()->keyBy('id');
        $tasks = $due->map(function ($row) use ($today) {
            $app = $row['app'];
            $deadline = $today->copy()->setTimestamp($row['due']);
            $reasons = $row['reasons'];
            if (count($reasons) === 1 && $app->next_action_at?->lte($today)) {
                $reasons = [$app->next_action];
            }
            if ($app->next_action && (! $app->next_action_at || $app->next_action_at->gt($today))) {
                $reasons[] = $app->next_action.($app->next_action_at ? ' · '.$app->next_action_at->tz($today->timezone)->format('d/m H:i') : '');
            }

            return ['app' => $app, 'deadline' => $deadline, 'labels' => $reasons];
        })->union($planned->map(fn ($app) => [
            'app' => $app, 'deadline' => $app->next_action_at?->tz($owner->timezone), 'labels' => [$app->next_action],
        ]))->sortBy(fn ($task) => $task['deadline']?->timestamp ?? PHP_INT_MAX)->values();

        return view('dashboard', compact('total', 'today', 'upcomingCount', 'offers', 'responseRate', 'tasks', 'next', 'recent', 'suggestions'));
    }

    public function analytics(Request $request)
    {
        $owner = $request->user();
        $filters = collect($this->filters($request))->only(['from', 'to', 'source'])->filter(fn ($value) => $value !== null)->all();
        $values = [];
        foreach (Tracking::METRICS as $metric => $label) {
            $values[$metric] = Tracking::filtered($owner, [...$filters, 'metric' => $metric])->count();
        }
        // One event timestamp per application keeps repeated responses out of denominators.
        $dates = ApplicationEvent::query()->effective()->where('user_id', $owner->id)
            ->select('application_id')
            ->selectRaw("min(occurred_at) filter (where kind='response_received') as responded,
                min(occurred_at) filter (where kind='status_changed' and to_status='Interview') as interviewed,
                min(occurred_at) filter (where kind='status_changed' and to_status='Offer') as offered")
            ->groupBy('application_id');
        $submitted = Tracking::filtered($owner, [...$filters, 'metric' => 'submitted'])
            ->leftJoinSub($dates, 'milestones', 'application_id', '=', 'applications.id');
        $sources = (clone $submitted)->selectRaw('source_normalized, min(source) as source, count(*) as total,
                count(interviewed) as interviews, count(offered) as offers')
            ->groupBy('source_normalized')->orderByDesc('offers')->orderByDesc('interviews')->orderByDesc('total')->get();
        $timing = $submitted->selectRaw('round(avg((responded at time zone ?)::date - applied_at), 1) as response_days,
                round(avg((interviewed at time zone ?)::date - applied_at), 1) as interview_days,
                round(avg((offered at time zone ?)::date - applied_at), 1) as offer_days', array_fill(0, 3, $owner->timezone))->first();
        $scope = Tracking::filtered($owner, $filters);
        $open = (clone $scope)->whereIn('status', Application::ACTIVE)->count();
        $closed = $scope->count() - $open;
        $today = today($owner->timezone)->toImmutable();
        $activity = $owner->applications()->leftJoinSub($dates, 'milestones', 'application_id', '=', 'applications.id')
            ->selectRaw('count(*) filter (where applied_at between ? and ?) as week,
                count(*) filter (where interviewed >= ?) as month_interviews,
                count(*) filter (where offered >= ?) as month_offers', [
                $today->startOfWeek(1)->toDateString(), $today->toDateString(),
                $today->startOfMonth()->utc(), $today->startOfMonth()->utc(),
            ])->first();
        $actions = Tracking::actions($owner);

        $goals = DB::table('analytics_goals')->where('user_id', $owner->id)->first();

        return view('analytics', compact('goals', 'filters', 'values', 'sources', 'timing', 'open', 'closed', 'today', 'activity', 'actions'));
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:250', 'source' => 'nullable|string|max:180', 'unknown' => 'nullable|boolean',
            'status' => ['nullable', Rule::in(array_keys(Application::LABELS))],
            'metric' => ['nullable', Rule::in(array_keys(Tracking::METRICS))],
            'sort' => 'nullable|in:created_at,updated_at,applied_at,deadline_at', 'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
    }
}
