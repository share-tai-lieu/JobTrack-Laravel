<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Interview;
use App\Models\User;

class Tracking
{
    public const METRICS = ['submitted' => 'Đã nộp', 'response_received' => 'Có phản hồi', 'Interview' => 'Vào phỏng vấn', 'Offer' => 'Nhận offer'];

    public static function interviews(User $user)
    {
        return Interview::whereHas('application', fn ($q) => $q->where('user_id', $user->id))->with('application');
    }

    public static function filtered(User $owner, array $filters, bool $trash = false)
    {
        $query = $owner->applications();
        if ($trash) {
            $query->onlyTrashed();
        }
        if (isset($filters['q'])) {
            $term = $filters['q'];
            $needle = '%'.addcslashes($term, '\\%_').'%';
            $query->where(fn ($q) => $q->where('company', 'ilike', $needle)->orWhere('position', 'ilike', $needle));
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['source'])) {
            $query->where('source_normalized', mb_strtolower($filters['source']));
        }
        if (! empty($filters['unknown'])) {
            $query->whereNull('source_normalized');
        }
        if (isset($filters['from'])) {
            $query->where('applied_at', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('applied_at', '<=', $filters['to']);
        }
        if ($metric = $filters['metric'] ?? null) {
            $query->whereNotNull('applied_at');
            if ($metric !== 'submitted') {
                $query->whereHas('effectiveEvents', fn ($q) => $metric === 'response_received'
                    ? $q->where('kind', $metric)
                    : $q->where('kind', 'status_changed')->where('to_status', $metric));
            }
        }

        return $query;
    }

    public static function actions(User $owner)
    {
        $now = now($owner->timezone);
        $limit = $now->copy()->addDays(3)->endOfDay()->utc();
        $waiting = $now->copy()->subDays(7)->toDateString();
        $rows = $owner->applications()->whereIn('status', Application::ACTIVE)
            ->where(fn ($q) => $q->where('next_action_at', '<=', $now->copy()->utc())
                ->orWhere(fn ($q) => $q->where('status', 'Saved')->where('deadline_at', '<=', $limit))
                ->orWhere(fn ($q) => $q->where('status', 'Applied')->where('applied_at', '<=', $waiting)
                    ->whereDoesntHave('effectiveEvents', fn ($e) => $e->where('kind', 'response_received'))))
            ->withExists(['effectiveEvents as responded' => fn ($e) => $e->where('kind', 'response_received')])->get();

        return $rows->map(function ($app) use ($now, $limit, $waiting, $owner) {
            $reasons = [];
            $times = [];
            if ($app->next_action_at && $app->next_action_at->lte($now)) {
                $reasons[] = $app->next_action.' · '.$app->next_action_at->tz($owner->timezone)->format('d/m H:i');
                $times[] = $app->next_action_at->timestamp;
            }
            if ($app->status === 'Saved' && $app->deadline_at && $app->deadline_at->lte($limit)) {
                $reasons[] = ($app->deadline_at->lt($now) ? 'Quá hạn nộp' : 'Hạn nộp').' · '.$app->deadline_at->tz($owner->timezone)->format('d/m H:i');
                $times[] = $app->deadline_at->timestamp;
            }
            if ($app->status === 'Applied' && ! $app->responded && $app->applied_at->toDateString() <= $waiting) {
                $reasons[] = 'Chưa có phản hồi sau ít nhất 7 ngày';
                $times[] = $app->applied_at->copy()->shiftTimezone($owner->timezone)->addDays(7)->timestamp;
            }

            return ['app' => $app, 'reasons' => $reasons, 'due' => min($times)];
        })->sortBy('due');
    }
}
