<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\ActivityRole;
use App\Enums\ActivityType;
use App\Enums\ProgressStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Activity extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'role' => ActivityRole::class,
            'progress_status' => ProgressStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function auditLabel(): string
    {
        return (string) $this->title;
    }
}
