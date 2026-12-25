<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'resume_version_id', 'linked_at', 'submitted_at', 'is_current'])]
class ApplicationResumeLink extends Model
{
    use HasUuids;

    public $timestamps = false;

    public function resumeVersion(): BelongsTo
    {
        return $this->belongsTo(ResumeVersion::class);
    }

    protected function casts(): array
    {
        return ['linked_at' => 'datetime', 'submitted_at' => 'datetime', 'is_current' => 'boolean'];
    }
}
