<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Enums\AcademicStatus;
use App\Enums\GpaStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

class AcademicRecord extends Model
{
    use Audited;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => AcademicStatus::class,
            'semester_no' => 'integer',
            'sks' => 'integer',
            'ips' => 'decimal:2',
            'ipk' => 'decimal:2',
            'is_transition_month' => 'boolean',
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

    /** Aman: IPK >= ambang + 0,20 · Waspada: ambang <= IPK < ambang + 0,20 · Di Bawah Standar: IPK < ambang. */
    public function gpaStatus(string|float $threshold): ?GpaStatus
    {
        if ($this->ipk === null) {
            return null;
        }

        $ipk = (int) round((float) $this->ipk * 100);
        $min = (int) round((float) $threshold * 100);

        return match (true) {
            $ipk < $min => GpaStatus::Below,
            $ipk < $min + GpaStatus::WARNING_MARGIN => GpaStatus::Warning,
            default => GpaStatus::Safe,
        };
    }

    /** "ganjil" | "genap" (data lama tanpa kolom semester_term dibaca dari paritas semester_no). */
    public function term(): string
    {
        return $this->semester_term ?: ($this->semester_no % 2 === 1 ? 'ganjil' : 'genap');
    }

    /** Tahun awal tahun akademik, mis. 2025 untuk "2025/2026". */
    public function startYear(): int
    {
        return (int) substr((string) $this->academic_year, 0, 4);
    }

    /** "Ganjil 2025/2026". */
    public function periodLabel(): string
    {
        return ucfirst($this->term()).' '.$this->academic_year;
    }

    /** Tanggal bawaan bila tanggal mulai tidak diisi: semester ganjil ⇒ 1 Sep (tahun awal), genap ⇒ 1 Feb (tahun akhir). */
    public function defaultPeriodDate(): Carbon
    {
        $start = $this->startYear();

        return $this->term() === 'ganjil' ? Carbon::create($start, 9, 1) : Carbon::create($start + 1, 2, 1);
    }

    /**
     * Tanggal acuan untuk Explorer Arsip, laporan bulanan, dan pengingat dashboard: tanggal mulai semester
     * yang diisi pengguna (kalender akademik bisa berbeda tiap tahun); bila kosong, tanggal bawaan.
     */
    public function periodDate(): Carbon
    {
        return $this->start_date ? $this->start_date->copy()->startOfDay() : $this->defaultPeriodDate();
    }

    /**
     * Posisi hari ini terhadap rentang semester; null bila tanggal mulai/selesai belum lengkap.
     *
     * @return array{state: 'upcoming'|'running'|'ended', day: int, total: int, left: int, percent: int, days_until: int}|null
     */
    public function timeline(Carbon $today): ?array
    {
        if (! $this->start_date || ! $this->end_date) {
            return null;
        }

        $start = $this->start_date->copy()->startOfDay();
        $end = $this->end_date->copy()->startOfDay();
        $today = $today->copy()->startOfDay();
        $total = (int) $start->diffInDays($end) + 1;

        if ($today->lt($start)) {
            return ['state' => 'upcoming', 'day' => 0, 'total' => $total, 'left' => $total, 'percent' => 0, 'days_until' => (int) $today->diffInDays($start)];
        }
        if ($today->gt($end)) {
            return ['state' => 'ended', 'day' => $total, 'total' => $total, 'left' => 0, 'percent' => 100, 'days_until' => 0];
        }

        $day = (int) $start->diffInDays($today) + 1;

        return ['state' => 'running', 'day' => $day, 'total' => $total, 'left' => $total - $day, 'percent' => (int) round($day / $total * 100), 'days_until' => 0];
    }

    public function auditLabel(): string
    {
        return 'Semester '.$this->semester_no.' ('.$this->academic_year.')';
    }
}
