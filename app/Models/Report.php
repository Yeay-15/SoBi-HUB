<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Report extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'report_type' => ReportType::class,
            'status' => ReportStatus::class,
            'year' => 'integer',
            'month' => 'integer',
            'semester_no' => 'integer',
            'narrative_json' => 'array',
            'snapshot_json' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function isLocked(): bool
    {
        return $this->status === ReportStatus::Submitted;
    }

    /** Awal periode: bulanan = tgl 1 bulan itu · semester ganjil = 1 Sep(year) · genap = 1 Feb(year+1) · tahunan = 1 Jan(year). */
    public function periodStart(): Carbon
    {
        return match ($this->report_type) {
            ReportType::Monthly => Carbon::create($this->year, $this->month, 1)->startOfDay(),
            ReportType::Semester => $this->semester_no === 1
                ? Carbon::create($this->year, 9, 1)->startOfDay()
                : Carbon::create($this->year + 1, 2, 1)->startOfDay(),
            ReportType::Annual => Carbon::create($this->year, 1, 1)->startOfDay(),
        };
    }

    /** Akhir periode: ganjil = akhir Jan(year+1) · genap = akhir Agu(year+1) · tahunan = akhir Des(year). */
    public function periodEnd(): Carbon
    {
        return match ($this->report_type) {
            ReportType::Monthly => $this->periodStart()->copy()->endOfMonth(),
            ReportType::Semester => $this->semester_no === 1
                ? Carbon::create($this->year + 1, 1, 1)->endOfMonth()
                : Carbon::create($this->year + 1, 8, 1)->endOfMonth(),
            ReportType::Annual => Carbon::create($this->year, 12, 1)->endOfMonth(),
        };
    }

    public function periodLabel(): string
    {
        return match ($this->report_type) {
            ReportType::Monthly => $this->periodStart()->locale('id')->translatedFormat('F Y'),
            ReportType::Semester => 'Semester '.($this->semester_no === 1 ? 'Ganjil' : 'Genap').' TA '.$this->year.'/'.($this->year + 1),
            ReportType::Annual => 'Tahun '.$this->year,
        };
    }

    public function title(): string
    {
        return $this->report_type->label().' - '.$this->periodLabel();
    }

    public function auditLabel(): string
    {
        return $this->title();
    }

    /** Isi narasi & snapshot besar: cukup dicatat "berubah". */
    public function auditHiddenAttributes(): array
    {
        return ['narrative_json', 'snapshot_json'];
    }
}
