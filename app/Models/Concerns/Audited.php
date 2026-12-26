<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat created/updated/deleted ke audit_logs. Model wajib punya kolom profile_id
 * dan mengimplementasikan auditLabel(). Hanya kejadian lewat model (bukan query massal).
 */
trait Audited
{
    /** Teks pendek yang menjelaskan baris ini (disimpan sebagai snapshot di log). */
    abstract public function auditLabel(): string;

    public static function bootAudited(): void
    {
        static::created(function (Model $m) {
            if (in_array('created', $m->auditEvents(), true)) {
                AuditLog::record('created', $m, $m->auditLabel());
            }
        });

        static::updated(function (Model $m) {
            if (! in_array('updated', $m->auditEvents(), true)) {
                return;
            }

            $changes = $m->auditChanges();

            if ($changes !== []) {
                AuditLog::record('updated', $m, $m->auditLabel(), $changes);
            }
        });

        static::deleted(function (Model $m) {
            if (in_array('deleted', $m->auditEvents(), true)) {
                AuditLog::record('deleted', $m, $m->auditLabel());
            }
        });
    }

    /** @return string[] */
    public function auditEvents(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /** Kolom yang perubahannya tidak dicatat sama sekali (turunan/derau). */
    public function auditIgnoredAttributes(): array
    {
        return [];
    }

    /** Kolom besar: dicatat hanya sebagai "berubah", tanpa isinya (mis. JSON snapshot/narasi). */
    public function auditHiddenAttributes(): array
    {
        return [];
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    public function auditChanges(): array
    {
        $ignored = array_merge(['created_at', 'updated_at'], $this->auditIgnoredAttributes());
        $hidden = $this->auditHiddenAttributes();
        $attributes = $this->getAttributes();
        $out = [];

        foreach (array_keys($this->getChanges()) as $column) {
            if (in_array($column, $ignored, true)) {
                continue;
            }

            if (in_array($column, $hidden, true)) {
                $out[$column] = ['old' => null, 'new' => '(isi diubah)'];

                continue;
            }

            $old = $this->auditValue($this->getRawOriginal($column));
            $new = $this->auditValue($attributes[$column] ?? null);

            if ($old !== $new) { // beda representasi saja (mis. "2026-12-05 00:00:00" vs "2026-12-05") bukan perubahan
                $out[$column] = ['old' => $old, 'new' => $new];
            }
        }

        return $out;
    }

    private function auditValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            $value = $value->value;
        }

        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        }

        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $value = (string) $value;

        if (preg_match('/^(\d{4}-\d{2}-\d{2}) 00:00:00$/', $value, $m)) {
            $value = $m[1];
        }

        return mb_strlen($value) > 120 ? mb_substr($value, 0, 120).'…' : $value;
    }
}
