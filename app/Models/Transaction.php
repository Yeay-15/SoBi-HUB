<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\PaymentMethod;
use App\Enums\Pocket;
use App\Enums\ReceiptStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Transaction extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pocket' => Pocket::class,
            'amount' => 'decimal:2',
            'tx_date' => 'date',
            'report_year' => 'integer',
            'report_month' => 'integer',
            'payment_method' => PaymentMethod::class,
            'receipt_status' => ReceiptStatus::class,
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /** Rincian belanja (opsional), urut sesuai input. */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Filter: month, year (periode laporan), pocket, category_id, receipt_status, q.
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['month'] ?? null, fn ($q, $v) => $q->where('report_month', $v))
            ->when($f['year'] ?? null, fn ($q, $v) => $q->where('report_year', $v))
            ->when($f['pocket'] ?? null, fn ($q, $v) => $q->where('pocket', $v))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['receipt_status'] ?? null, fn ($q, $v) => $q->where('receipt_status', $v))
            ->when($f['q'] ?? null, function ($q, $v) {
                $like = '%'.addcslashes($v, '%_\\').'%';
                $q->where(fn ($w) => $w->where('description', 'like', $like)->orWhere('merchant', 'like', $like));
            });
    }

    public function auditLabel(): string
    {
        return '"'.$this->description.'" - Rp '.number_format((float) $this->amount, 0, ',', '.');
    }

    /** receipt_status turunan otomatis dari lampiran (D-06): tidak dicatat agar log tidak berisik. */
    public function auditIgnoredAttributes(): array
    {
        return ['receipt_status'];
    }
}
