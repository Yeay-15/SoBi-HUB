<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\DocSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'doc_slot' => DocSlot::class,
            'size_bytes' => 'integer',
            'has_sobi_attribute' => 'boolean',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function humanSize(): string
    {
        return $this->size_bytes >= 1048576
            ? number_format($this->size_bytes / 1048576, 1, ',', '.').' MB'
            : number_format(max(1, $this->size_bytes / 1024), 0, ',', '.').' KB';
    }

    public function auditLabel(): string
    {
        return $this->original_name.' ('.($this->doc_slot?->label() ?? '-').')';
    }

    /** Caption/atribut diubah sering dan tidak penting: hanya catat tambah & hapus file. */
    public function auditEvents(): array
    {
        return ['created', 'deleted'];
    }
}
