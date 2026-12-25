<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'duration_minutes', 'timezone', 'starts_at', 'format', 'location', 'preparation', 'notes', 'status'])]
class Interview extends Model
{
    use HasUuids;

    public const FORMATS = ['Online' => 'Trực tuyến', 'Phone' => 'Điện thoại', 'On-site' => 'Trực tiếp', 'Other' => 'Khác'];

    public const LABELS = ['Scheduled' => 'Đã lên lịch', 'Completed' => 'Hoàn thành', 'Cancelled' => 'Đã hủy'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'version' => 'integer'];
    }
}
