<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Throwable;

/**
 * Log aktivitas (Fase 3b-2). Sengaja bernama AuditLog agar tidak bertabrakan dengan model
 * Activity (= Kegiatan). Hanya tambah-baris: tidak ada updated_at, tidak ada UI untuk mengubah/menghapus.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** kunci subject_type => label tampilan */
    public const SUBJECTS = [
        'transaction' => 'Pengeluaran',
        'funding' => 'Dana Masuk',
        'activity' => 'Kegiatan',
        'academic' => 'Akademik',
        'attachment' => 'Lampiran',
        'report' => 'Laporan',
        'profile' => 'Pengaturan',
    ];

    public const EVENTS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
        'backup' => 'Backup',
        'import' => 'Impor',
        'restore' => 'Pemulihan',
        'export' => 'Ekspor',
        'recompress' => 'Kompres ulang',
        'override' => 'Override alokasi',
        'reset' => 'Reset alokasi',
        'login' => 'Masuk',
        'logout' => 'Keluar',
    ];

    private const FIELDS = [
        'amount' => 'Nominal',
        'rincian' => 'Rincian belanja',
        'tx_date' => 'Tanggal',
        'description' => 'Keterangan',
        'merchant' => 'Merchant',
        'category_id' => 'Kategori',
        'pocket' => 'Pos',
        'payment_method' => 'Metode bayar',
        'report_year' => 'Tahun laporan',
        'report_month' => 'Bulan laporan',
        'received_at' => 'Tanggal diterima',
        'period_year' => 'Tahun periode',
        'coverage_months' => 'Cakupan (bulan)',
        'coverage_start_month' => 'Bulan mulai cakupan',
        'semester_term' => 'Semester',
        'destination_account' => 'Rekening tujuan',
        'notes' => 'Catatan',
        'title' => 'Judul',
        'type' => 'Jenis',
        'organizer' => 'Penyelenggara',
        'role' => 'Peran',
        'start_date' => 'Mulai',
        'end_date' => 'Selesai',
        'location' => 'Lokasi',
        'progress_status' => 'Progres',
        'summary' => 'Ringkasan',
        'semester_no' => 'Semester',
        'academic_year' => 'Tahun akademik',
        'start_date' => 'Tanggal mulai semester',
        'end_date' => 'Tanggal selesai semester',
        'status' => 'Status',
        'sks' => 'SKS',
        'ips' => 'IPS',
        'ipk' => 'IPK',
        'is_transition_month' => 'Bulan pergantian semester',
        'caption' => 'Caption',
        'has_sobi_attribute' => 'Atribut Sobat Bumi',
        'doc_slot' => 'Jenis dokumen',
        'name' => 'Nama',
        'nim' => 'NIM',
        'program_study' => 'Program studi',
        'faculty' => 'Fakultas',
        'university' => 'Perguruan tinggi',
        'cohort_year' => 'Angkatan',
        'batch_name' => 'Nama angkatan',
        'academic_status' => 'Status kuliah',
        'korwil_name' => 'Nama Korwil',
        'korwil_contact' => 'Kontak Korwil',
        'gpa_threshold' => 'Batas minimal IPK',
        'report_due_day' => 'Tanggal jatuh tempo',
        'carry_over_enabled' => 'Carry-over saldo',
        'allocated_amount' => 'Nominal alokasi',
        'narrative_json' => 'Narasi',
        'snapshot_json' => 'Snapshot',
        'submitted_at' => 'Waktu dilaporkan',
        'submission_notes' => 'Catatan pelaporan',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'subject_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** Kedalaman pembungkaman (impor massal mencatat satu ringkasan, bukan satu baris per data). */
    private static int $muted = 0;

    /** Jalankan $callback tanpa mencatat kejadian per-model ke log. */
    public static function withoutRecording(callable $callback): mixed
    {
        self::$muted++;

        try {
            return $callback();
        } finally {
            self::$muted--;
        }
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public static function keyFor(Model $model): string
    {
        return match (true) {
            $model instanceof Transaction => 'transaction',
            $model instanceof FundingDisbursement => 'funding',
            $model instanceof Activity => 'activity',
            $model instanceof AcademicRecord => 'academic',
            $model instanceof Attachment => 'attachment',
            $model instanceof Report => 'report',
            $model instanceof Profile => 'profile',
            default => Str::snake(class_basename($model)),
        };
    }

    public static function fieldLabel(string $column): string
    {
        return self::FIELDS[$column] ?? $column;
    }

    public function subjectName(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? ($this->subject_type ?: '-');
    }

    public function eventName(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    /**
     * Catat satu kejadian. Kegagalan mencatat log TIDAK boleh menggagalkan operasi utama,
     * jadi semua galat ditelan (dilaporkan ke log aplikasi saja).
     */
    public static function record(
        string $event,
        ?Model $subject = null,
        ?string $label = null,
        array $details = [],
        ?int $profileId = null
    ): void {
        if (self::$muted > 0) {
            return;
        }

        try {
            $profileId ??= $subject?->profile_id;

            if (! $profileId) {
                return;
            }

            static::create([
                'profile_id' => $profileId,
                'event' => $event,
                'subject_type' => $subject ? self::keyFor($subject) : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $label !== null ? Str::limit($label, 250, '…') : null,
                'details' => $details === [] ? null : $details,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
