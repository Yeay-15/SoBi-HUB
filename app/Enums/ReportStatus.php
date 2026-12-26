<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft', self::Ready => 'Siap Submit', self::Submitted => 'Sudah Dilaporkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::Ready => 'bg-sky-100 text-sky-700',
            self::Submitted => 'bg-emerald-100 text-emerald-700',
        };
    }
}
