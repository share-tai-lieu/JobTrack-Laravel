<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'kind', 'seq', 'event_key', 'from_status', 'to_status', 'effective_date', 'occurred_at', 'reason', 'corrects_id'])]
class ApplicationEvent extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    public const LABELS = ['created' => 'Tạo hồ sơ', 'submitted' => 'Nộp hồ sơ', 'response_received' => 'Nhận phản hồi', 'status_changed' => 'Đổi trạng thái', 'trashed' => 'Chuyển vào thùng rác', 'restored' => 'Khôi phục', 'correction' => 'Hiệu chỉnh'];

    public function scopeEffective($query)
    {
        return $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('application_events as fixes')->whereColumn('fixes.corrects_id', 'application_events.id'));
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'effective_date' => 'date'];
    }
}
