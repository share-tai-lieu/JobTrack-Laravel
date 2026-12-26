<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicationWorkflow
{
    public function save(User $owner, array $input, ?string $id = null): string
    {
        return Mutation::run($owner, 'applications.save.'.$id, $input, function ($data) use ($owner, $id) {
            $app = $id ? $owner->applications()->lockForUpdate()->findOrFail($id)
                       : $owner->applications()->make(['status' => 'Saved']);
            if ($id) {
                if ((int) $data['version'] !== $app->version && ! request()->expectsJson()) {
                    abort(response()->view('applications.conflict', ['app' => $app, 'draft' => $data], 409));
                }
                Mutation::checkVersion($data['version'], $app->version);
                $app->version++;
            }
            $previous = $app->status;
            $firstSubmission = ! $app->applied_at && ! in_array($data['status'], ['Saved', 'Withdrawn'], true);
            if (! isset($app->options()[$data['status']])) {
                throw ValidationException::withMessages(['status' => 'Không thể quay lại vòng trước hoặc mở lại hồ sơ đã kết thúc.']);
            }
            if ($firstSubmission && empty($data['applied_at'])) {
                throw ValidationException::withMessages(['applied_at' => 'Hãy chọn ngày đã nộp hồ sơ.']);
            }
            if (! $firstSubmission && isset($data['applied_at']) && $data['applied_at'] !== $app->applied_at?->toDateString()) {
                throw ValidationException::withMessages(['applied_at' => 'Ngày nộp không khớp với lịch sử.']);
            }
            if ($firstSubmission) {
                $app->applied_at = $data['applied_at'];
            }
            if (! empty($data['response']) && ! $app->applied_at) {
                throw ValidationException::withMessages(['response' => 'Chỉ ghi phản hồi sau khi nộp hồ sơ.']);
            }
            foreach (['deadline_at', 'next_action_at'] as $field) {
                if (isset($data[$field])) {
                    $data[$field] = Carbon::parse($data[$field], $owner->timezone)->utc();
                }
            }
            $app->fill(Arr::except($data, ['version', 'applied_at', 'response', 'cancel_interviews']));
            $app->normalized_url = $this->normalizeUrl($app->url);
            $app->source_normalized = $app->source !== null ? mb_strtolower($app->source) : null;
            $app->job_code_normalized = $app->job_code !== null ? mb_strtolower($app->job_code) : null;
            $this->checkDuplicate($owner, $app);
            if ($id && $previous !== $app->status && ! in_array($app->status, Application::ACTIVE, true)) {
                $future = $app->interviews()->where('status', 'Scheduled')->where('starts_at', '>', now());
                if ($future->exists() && empty($data['cancel_interviews'])) {
                    throw ValidationException::withMessages(['cancel_interviews' => 'Xác nhận hủy lịch sắp tới trước khi kết thúc hồ sơ.']);
                }
                $future->increment('version', 1, ['status' => 'Cancelled']);
            }
            $app->save();
            if (! $id) {
                $this->record($app, 'created', ['to_status' => 'Saved']);
            }
            if ($firstSubmission) {
                $this->record($app, 'submitted', ['effective_date' => $app->applied_at]);
            }
            if ($previous !== $app->status) {
                $this->record($app, 'status_changed', ['from_status' => $previous, 'to_status' => $app->status]);
            }
            if (! empty($data['response'])) {
                $this->record($app, 'response_received');
            }

            return $app->id;
        });
    }

    public function correct(User $owner, string $id, array $input): void
    {
        Mutation::run($owner, 'correct.'.$id, $input, function ($data) use ($owner, $id) {
            $app = $owner->applications()->lockForUpdate()->findOrFail($id);
            Mutation::checkVersion($data['version'], $app->version);
            $event = $app->effectiveEvents()->whereIn('kind', ['status_changed', 'response_received'])->findOrFail($data['event']);
            $fix = ['corrects_id' => $event->id, 'reason' => $data['reason']];
            if ($event->kind === 'status_changed') {
                if ($event->to_status !== $app->status || $app->effectiveEvents()->where('kind', 'status_changed')->where('seq', '>', $event->seq)->exists()) {
                    throw ValidationException::withMessages(['event' => 'Chỉ có thể hoàn tác lần chuyển trạng thái gần nhất.']);
                }
                $app->status = $event->from_status;
                if ($app->status === 'Saved' && $app->applied_at) {
                    if ($app->effectiveEvents()->where('kind', 'response_received')->exists() || $app->links()->whereNotNull('submitted_at')->exists()) {
                        throw ValidationException::withMessages(['event' => 'Không thể bỏ ngày nộp khi còn phản hồi hoặc đã gửi CV.']);
                    }
                    $submitted = $app->effectiveEvents()->where('kind', 'submitted')->sole();
                    $this->record($app, 'correction', ['corrects_id' => $submitted->id, 'reason' => $data['reason']]);
                    $app->applied_at = null;
                }
                $fix += ['from_status' => $event->to_status, 'to_status' => $event->from_status];
            }
            $this->record($app, 'correction', $fix);
            $app->version++;
            $app->save();

            return $id;
        });
    }

    public function trash(User $owner, string $id, array $data, bool $restore): void
    {
        Mutation::run($owner, ($restore ? 'restore.' : 'trash.').$id, $data, function ($data) use ($id, $owner, $restore) {
            $query = $owner->applications();
            if ($restore) {
                $query->onlyTrashed();
            }
            $app = $query->lockForUpdate()->findOrFail($id);
            Mutation::checkVersion($data['version'], $app->version);
            $app->version++;
            if ($restore) {
                $this->checkDuplicate($owner, $app);
                $app->restore();
            } else {
                $app->save();
                $app->delete();
            }
            $this->record($app, $restore ? 'restored' : 'trashed');

            return $id;
        });
    }

    private function record(Application $app, string $kind, array $values = []): void
    {
        $app->events()->create([...$values, 'user_id' => $app->user_id, 'kind' => $kind,
            'seq' => 1 + ($app->events()->max('seq') ?? 0), 'event_key' => Str::uuid(), 'occurred_at' => now()]);
    }

    private function checkDuplicate(User $owner, Application $app): void
    {
        if (! in_array($app->status, Application::ACTIVE, true)) {
            return;
        }
        $hasCode = $app->source_normalized !== null && $app->job_code_normalized !== null;
        if (! $app->normalized_url && ! $hasCode) {
            return;
        }
        $duplicate = $owner->applications()->whereIn('status', Application::ACTIVE)
            ->when($app->exists, fn ($q) => $q->whereKeyNot($app->id))
            ->where(function ($q) use ($app, $hasCode) {
                if ($app->normalized_url) {
                    $q->where('normalized_url', $app->normalized_url);
                }
                if ($hasCode) {
                    $q->orWhere(fn ($pair) => $pair->where('source_normalized', $app->source_normalized)
                        ->where('job_code_normalized', $app->job_code_normalized));
                }
            })->first();
        if ($duplicate) {
            if (request()->expectsJson()) {
                abort(409, 'Tin này đã có trong danh sách.');
            }
            session()->flash('duplicate', $duplicate->id);
            throw ValidationException::withMessages(['url' => 'Tin này trùng đường dẫn hoặc mã tin của '.$duplicate->company.'.']);
        }
    }

    public function normalizeUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $p = parse_url($url);
        if (! isset($p['scheme'],$p['host']) || isset($p['user'])) {
            throw ValidationException::withMessages(['url' => 'Đường dẫn phải có tên miền và không chứa thông tin đăng nhập.']);
        }
        $scheme = strtolower($p['scheme']);
        $port = $p['port'] ?? null;
        $value = $scheme.'://'.strtolower($p['host']);
        if ($port !== null && $port !== ($scheme === 'https' ? 443 : 80)) {
            $value .= ':'.$port;
        }
        $value .= ($p['path'] ?? '').(isset($p['query']) ? '?'.$p['query'] : '');
        if (strlen($value) > 2048) {
            throw ValidationException::withMessages(['url' => 'Đường dẫn quá dài.']);
        }

        return $value;
    }
}
