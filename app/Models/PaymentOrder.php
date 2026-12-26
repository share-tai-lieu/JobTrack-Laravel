<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentOrder extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['id'];

    public const LABELS = ['pending' => 'Chờ thanh toán', 'review' => 'Đang đối soát', 'cancelled' => 'Đã hủy', 'expired' => 'Hết hạn', 'completed' => 'Đã thanh toán'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'expires_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function effectiveStatus(): string
    {
        return $this->status === 'pending' && $this->expires_at->isPast() ? 'expired' : $this->status;
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
