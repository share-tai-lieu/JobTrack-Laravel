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
        $meetings = Tracking::interviews($user)
            ->orderByRaw("case when status='Scheduled' and starts_at >= now() then 0 else 1 end")
            ->orderBy('starts_at')->paginate(20);

        return view('calendar', compact('jobs', 'meetings'));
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
            'timezone' => 'required|in:Asia/Ho_Chi_Minh,Asia/Bangkok,Asia/Tokyo,Asia/Singapore,Asia/Seoul,UTC',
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
            $start = Carbon::parse($data['starts_at'], $data['timezone'])->utc();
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

    public function ics(Request $request, string $interview)
    {
        $meeting = Tracking::interviews($request->user())->findOrFail($interview);
        $stamp = 'Ymd\THis\Z';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//JobTrack//Calendar//VI', 'BEGIN:VEVENT',
            'UID:'.$meeting->id.'@jobtrack', 'SEQUENCE:'.($meeting->version - 1),
            'DTSTAMP:'.now()->utc()->format($stamp), 'DTSTART:'.$meeting->starts_at->utc()->format($stamp),
            'DTEND:'.$meeting->starts_at->utc()->addMinutes($meeting->duration_minutes)->format($stamp),
            'SUMMARY:'.$this->escape($meeting->title.' · '.$meeting->application->company),
            'LOCATION:'.$this->escape((string) $meeting->location),
            'STATUS:'.($meeting->status === 'Cancelled' ? 'CANCELLED' : 'CONFIRMED'), 'END:VEVENT', 'END:VCALENDAR'];

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="jobtrack-'.$meeting->id.'.ics"']);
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
