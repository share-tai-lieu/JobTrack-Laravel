<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company', 'position', 'status', 'source', 'source_normalized', 'url', 'normalized_url', 'job_code', 'job_code_normalized', 'location', 'work_mode', 'job_description', 'salary_text', 'salary_min', 'salary_max', 'currency', 'period', 'applied_at', 'deadline_at', 'next_action', 'next_action_at', 'notes'])]
class Application extends Model
{
    use HasUuids;
    use SoftDeletes;

    public const LABELS = ['Saved' => 'Đã lưu', 'Applied' => 'Đã nộp', 'Screening' => 'Sàng lọc', 'Interview' => 'Phỏng vấn', 'Offer' => 'Nhận offer', 'Rejected' => 'Từ chối', 'Withdrawn' => 'Đã rút'];

    public const ACTIVE = ['Saved', 'Applied', 'Screening', 'Interview'];

    protected function casts(): array
    {
        return ['applied_at' => 'date', 'deadline_at' => 'datetime', 'next_action_at' => 'datetime', 'history_complete' => 'boolean', 'version' => 'integer'];
    }

    public function options(): array
    {
        $keys = array_keys(self::LABELS);

        return in_array($this->status, self::ACTIVE, true)
            ? array_slice(self::LABELS, array_search($this->status, $keys, true))
            : [$this->status => self::LABELS[$this->status]];
    }

    public function companyInitials(): string
    {
        $name = trim($this->company);
        $short = preg_replace('/^Công ty\s+(?:TNHH|cổ phần|CP)?\s*/iu', '', $name) ?: $name;
        $words = preg_split('/\s+/u', $short);
        $last = end($words);
        if (preg_match('/^[A-ZĐ]{2,3}$/u', $last)) {
            return $last;
        }

        return collect(array_slice($words, 0, 2))->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }

    public function effectiveEvents(): HasMany
    {
        $events = $this->events();
        $events->getQuery()->effective();

        return $events;
    }

    public function events(): HasMany
    {
        return $this->hasMany(ApplicationEvent::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(ApplicationResumeLink::class);
    }
}
