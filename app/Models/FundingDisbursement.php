<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\Pocket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FundingDisbursement extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pocket' => Pocket::class,
            'amount' => 'decimal:2',
            'received_at' => 'date',
            'period_year' => 'integer',
            'coverage_months' => 'integer',
            'coverage_start_month' => 'integer',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(MonthlyAllocation::class, 'disbursement_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** "Semester Ganjil 2026/2027" untuk UKT/SPP, selain itu "Periode 2026". */
    public function periodLabel(): string
    {
        if ($this->pocket === Pocket::Ukt && $this->semester_term) {
            return 'Semester '.ucfirst($this->semester_term).' '.$this->period_year.'/'.($this->period_year + 1);
        }

        return 'Periode '.$this->period_year;
    }

    public function auditLabel(): string
    {
        $period = $this->pocket === Pocket::Ukt && $this->semester_term
            ? ucfirst($this->semester_term).' '.$this->period_year.'/'.($this->period_year + 1)
            : $this->period_year;

        return 'Dana '.($this->pocket?->label() ?? '-').' '.$period.' - Rp '.number_format((float) $this->amount, 0, ',', '.');
    }
}
