<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Interview;
use App\Services\Mutation;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InterviewController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $jobs = $user->applications()->whereIn('status', Application::ACTIVE)->orderBy('company')->get();
        $filters = array_filter($request->validate([
            'mode' => 'nullable|in:list,week,month',
            'day' => 'nullable|date_format:Y-m-d|after:1900-01-01|before:2200-01-01',
            'category' => 'nullable|in:all,today,upcoming,completed,overdue,cancelled',
            'company' => 'nullable|string|max:250',
            'format' => ['nullable', Rule::in(array_keys(Interview::FORMATS))],
            'size' => 'nullable|integer|in:10,20,50',
        ]), fn ($value) => $value !== null);
        $mode = $filters['mode'] ?? 'list';
        $category = $filters['category'] ?? 'all';
        $today = today($user->timezone)->toImmutable();
        $day = isset($filters['day']) ? Carbon::parse($filters['day'], $user->timezone)->toImmutable() : $today;
        $start = ($mode === 'month' ? $day->startOfMonth() : $day)->startOfWeek(Carbon::MONDAY);
        $end = $mode === 'month' ? $start->addWeeks(6) : $start->addWeek();
        $query = Tracking::interviews($user);
        $companies = $user->applications()->whereHas('interviews')->distinct()->orderBy('company')->pluck('company');
        if (isset($filters['format'])) {
            $query->where('format', $filters['format']);
        }
        if (isset($filters['company'])) {
            $query->whereHas('application', fn ($q) => $q->where('company', $filters['company']));
        }

        // A scheduled interview belongs to exactly one local calendar day group.
        $bucket = "case when status='Completed' then 'completed' when status='Cancelled' then 'cancelled'
            when starts_at < ? then 'overdue' when starts_at < ? then 'today' else 'upcoming' end";
        $bounds = [$today->utc(), $today->addDay()->utc()];
        $counts = (clone $query)->toBase()->selectRaw("$bucket as category, count(*) as total", $bounds)
            ->groupBy('category')->pluck('total', 'category');
        $counts['all'] = $counts->sum();
        if ($category !== 'all') {
            $query->whereRaw("($bucket) = ?", [...$bounds, $category]);
        }
        if ($mode !== 'list') {
            $query->where('starts_at', '>=', $start->utc())->where('starts_at', '<', $end->utc());
        }
        $query->select('interviews.*')->selectRaw("$bucket as category", $bounds)->orderBy('starts_at')->orderBy('id');
        if ($request->boolean('export')) {
            return $this->calendarFile($query->get(), 'calendar');
        }
        $meetings = $mode === 'list'
            ? $query->paginate((int) ($filters['size'] ?? 10))->appends($filters)
            : $query->get()->groupBy(fn ($meeting) => $meeting->starts_at->tz($user->timezone)->toDateString());

        return view('calendar', compact('jobs', 'meetings', 'filters', 'companies', 'mode', 'category', 'today', 'day', 'start', 'counts'));
    }

    public function edit(Request $request, string $interview)
    {
        $meeting = Tracking::interviews($request->user())->findOrFail($interview);

        return view('interviews.edit', compact('meeting'));
    }

    public function save(Request $request, ?string $interview = null)
    {
        $owner = $request->user();
        $data = $request->validate([
            'request_key' => 'required|uuid', 'version' => $interview ? 'required|integer|min:1' : 'prohibited',
            'application_id' => 'required|uuid', 'title' => 'required|string|max:255',
            'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'timezone' => 'required|timezone', 'fold' => 'nullable|in:first,second',
            'duration_minutes' => 'required|integer|min:1|max:1440', 'location' => 'nullable|string|max:2048',
            'format' => ['required', Rule::in(array_keys(Interview::FORMATS))],
            'preparation' => 'nullable|string|max:5000', 'notes' => 'nullable|string|max:5000',
            'status' => ['required', Rule::in($interview ? array_keys(Interview::LABELS) : ['Scheduled'])],
            'overlap' => 'sometimes|boolean',
        ]);

        Mutation::run($owner, 'interviews.save.'.$interview, $data, function ($data) use ($owner, $interview) {
            $app = $owner->applications()->lockForUpdate()->findOrFail($data['application_id']);
            $meeting = $interview ? $app->interviews()->lockForUpdate()->findOrFail($interview) : $app->interviews()->make();
            if ($interview) {
                Mutation::checkVersion($data['version'], $meeting->version);
                $meeting->version++;
            }
            $wall = Carbon::parse($data['starts_at'], 'UTC');
            $zone = new \DateTimeZone($data['timezone']);
            $offsets = array_unique(array_column($zone->getTransitions($wall->timestamp - 86400, $wall->timestamp + 86400), 'offset'));
            $matches = [];
            foreach ($offsets as $offset) {
                $utc = $wall->copy()->subSeconds($offset);
                if ($utc->copy()->tz($zone)->format('Y-m-d\TH:i') === $data['starts_at']) {
                    $matches[$utc->timestamp] = $utc;
                }
            }
            ksort($matches);
            if (! $matches) {
                throw ValidationException::withMessages(['starts_at' => 'Giờ này không tồn tại do đổi giờ mùa hè. Hãy chọn lại.']);
            }
            if (count($matches) > 1 && empty($data['fold'])) {
                throw ValidationException::withMessages(['fold' => 'Giờ này có hai lần. Hãy chọn lần đầu hoặc lần sau.']);
            }
            $start = ($data['fold'] ?? null) === 'second' ? end($matches) : reset($matches);
            unset($data['fold']);
            if ($data['status'] === 'Scheduled') {
                if (! in_array($app->status, Application::ACTIVE, true)) {
                    throw ValidationException::withMessages(['application_id' => 'Hồ sơ đã kết thúc.']);
                }
                $end = $start->copy()->addMinutes((int) $data['duration_minutes']);
                $conflict = Tracking::interviews($owner)->where('status', 'Scheduled')
                    ->when($interview, fn ($q) => $q->whereKeyNot($interview))
                    ->where('starts_at', '<', $end)->whereRaw("starts_at + duration_minutes * interval '1 minute' > ?", [$start])->first();
                if ($conflict && empty($data['overlap'])) {
                    throw ValidationException::withMessages(['overlap' => 'Trùng giờ với '.$conflict->title.' tại '.$conflict->application->company.'. Hãy đổi giờ hoặc xác nhận lưu.']);
                }
            }
            unset($data['version'],$data['application_id'],$data['overlap']);
            $meeting->fill([...$data, 'starts_at' => $start])->save();

            return $meeting->id;
        });

        return to_route('calendar')->with('ok', 'Đã lưu lịch phỏng vấn.');
    }

    public function destroy(Request $request, string $interview)
    {
        $owner = $request->user();
        $data = $request->validate(['version' => 'required|integer', 'request_key' => 'required|uuid', 'confirm' => 'accepted']);
        Mutation::run($owner, 'meeting.remove.'.$interview, $data, function ($data) use ($owner, $interview) {
            $meeting = Tracking::interviews($owner)->lockForUpdate()->findOrFail($interview);
            Mutation::checkVersion($data['version'], $meeting->version);
            $meeting->delete();

            return $interview;
        });

        return to_route('calendar')->with('ok', 'Đã xóa lịch nhập nhầm.');
    }

    public function ics(Request $request, string $interview)
    {
        $meeting = Tracking::interviews($request->user())->findOrFail($interview);

        return $this->calendarFile([$meeting], $meeting->id);
    }

    private function calendarFile(iterable $meetings, string $filename)
    {
        $stamp = 'Ymd\THis\Z';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//JobTrack//Calendar//VI'];
        foreach ($meetings as $meeting) {
            array_push($lines, 'BEGIN:VEVENT',
                'UID:'.$meeting->id.'@jobtrack', 'SEQUENCE:'.($meeting->version - 1),
                'DTSTAMP:'.now()->utc()->format($stamp), 'DTSTART:'.$meeting->starts_at->utc()->format($stamp),
                'DTEND:'.$meeting->starts_at->utc()->addMinutes($meeting->duration_minutes)->format($stamp),
                'SUMMARY:'.$this->escape($meeting->title.' · '.$meeting->application->company),
                'LOCATION:'.$this->escape((string) $meeting->location),
                'STATUS:'.($meeting->status === 'Cancelled' ? 'CANCELLED' : 'CONFIRMED'), 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="jobtrack-'.$filename.'.ics"']);
    }

    private function escape(string $value): string
    {
        $value = str_replace(['\\', ',', ';', "\r", "\n"], ['\\\\', '\,', '\;', '', '\n'], $value);
        $chunks = [];
        while (strlen($value) > 65) {
            $chunk = mb_strcut($value, 0, 65);
            $chunks[] = $chunk;
            $value = substr($value, strlen($chunk));
        }

        return implode("\r\n ", [...$chunks, $value]);
    }
}
