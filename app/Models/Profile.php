<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
    use Audited;

    protected $guarded = [];

    /** Log aktivitas dikelompokkan per profil; untuk model Profile sendiri kuncinya adalah id-nya. */
    public function getProfileIdAttribute(): int
    {
        return (int) $this->id;
    }

    public function auditLabel(): string
    {
        return 'Pengaturan profil';
    }

    /** Hanya perubahan: pembuatan profil terjadi sekali (seeder/setup) dan bukan keputusan pengguna. */
    public function auditEvents(): array
    {
        return ['updated'];
    }

    protected function casts(): array
    {
        return [
            'gpa_threshold' => 'decimal:2',
            'report_due_day' => 'integer',
            'cohort_year' => 'integer',
            'carry_over_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(FundingDisbursement::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }
}
