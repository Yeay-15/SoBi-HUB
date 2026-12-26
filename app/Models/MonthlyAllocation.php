<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MonthlyAllocation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'allocated_amount' => 'decimal:2',
            'carry_over_amount' => 'decimal:2',
            'is_manual_override' => 'boolean',
        ];
    }

    public function disbursement(): BelongsTo
    {
        return $this->belongsTo(FundingDisbursement::class, 'disbursement_id');
    }

    public function label(): string
    {
        return Carbon::create($this->year, $this->month, 1)->locale('id')->translatedFormat('F Y');
    }
}
