<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Models\ResumeVersion;
use App\Services\ApplicationWorkflow;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationWorkflow $workflow) {}

    public function index(Request $request)
    {
        $owner = $request->user();
        $trash = $request->routeIs('applications.trash');
        $filters = $this->filters($request);
        $sort = $filters['sort'] ?? 'updated_at';
        $jobs = Tracking::filtered($owner, $filters, $trash)
            ->orderByRaw($sort.($sort === 'deadline_at' ? ' asc' : ' desc').' nulls last')
            ->orderByDesc('id')->paginate(20)->withQueryString();
        if ($jobs->currentPage() > $jobs->lastPage()) {
            return redirect($jobs->url($jobs->lastPage()));
        }
        if (! $trash) {
            $request->session()->put('jobs_filters', [...$filters, 'page' => $jobs->currentPage()]);
        }

        return view('applications.index', compact('jobs', 'trash', 'filters'));
    }

    public function create()
    {
        return view('applications.form', ['app' => new Application(['status' => 'Saved'])]);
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

    public function dashboard(Request $request)
    {
        $owner = $request->user();
        $counts = $owner->applications()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $actions = Tracking::actions($owner);
        $next = Tracking::interviews($owner)->where('status', 'Scheduled')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(4)->get();
        $recent = $owner->applications()->latest('updated_at')->orderByDesc('id')->limit(5)->get();

        return view('dashboard', compact('counts', 'actions', 'next', 'recent'));
    }

    public function analytics(Request $request)
    {
        $owner = $request->user();
        $filters = collect($this->filters($request))->only(['from', 'to', 'source'])->filter(fn ($value) => $value !== null)->all();
        $values = [];
        foreach (Tracking::METRICS as $metric => $label) {
            $values[$metric] = Tracking::filtered($owner, [...$filters, 'metric' => $metric])->count();
        }
        $sources = Tracking::filtered($owner, [...$filters, 'metric' => 'submitted'])
            ->selectRaw('source_normalized, min(source) as source, count(*) as total')
            ->groupBy('source_normalized')->orderByDesc('total')->get();

        return view('analytics', compact('filters', 'values', 'sources'));
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:250', 'source' => 'nullable|string|max:180', 'unknown' => 'nullable|boolean',
            'status' => ['nullable', Rule::in(array_keys(Application::LABELS))],
            'metric' => ['nullable', Rule::in(array_keys(Tracking::METRICS))],
            'sort' => 'nullable|in:updated_at,applied_at,deadline_at', 'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
    }
}
