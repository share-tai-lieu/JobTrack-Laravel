<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_master', 'archived_at'])]
class Resume extends Model
{
    use HasUuids;

    public function versions(): HasMany
    {
        return $this->hasMany(ResumeVersion::class);
    }
}
