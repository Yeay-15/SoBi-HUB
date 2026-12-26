<?php

namespace App\Enums;

enum ProgressStatus: string
{
    case Rencana = 'rencana';
    case Pelaksanaan = 'pelaksanaan';
    case Evaluasi = 'evaluasi';
    case Selesai = 'selesai';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Rencana => 'bg-slate-100 text-slate-600',
            self::Pelaksanaan => 'bg-sky-100 text-sky-700',
            self::Evaluasi => 'bg-amber-100 text-amber-800',
            self::Selesai => 'bg-emerald-100 text-emerald-700',
        };
    }
}
