<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['pro_expires_at' => 'datetime'];
    }

    public static function isProFor(string $userId): bool
    {
        return self::whereKey($userId)->where('tier', 'pro')->where('pro_expires_at', '>', now())->exists();
    }
}
