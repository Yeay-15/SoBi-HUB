<?php

namespace App\Enums;

enum GpaStatus: string
{
    case Safe = 'safe';
    case Warning = 'warning';
    case Below = 'below';

    /** Selisih (x100) di atas ambang batas yang masih dianggap "Waspada" (0,20 poin IPK). */
    public const WARNING_MARGIN = 20;

    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Aman', self::Warning => 'Waspada', self::Below => 'Di Bawah Standar',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Safe => 'bg-emerald-100 text-emerald-700',
            self::Warning => 'bg-amber-100 text-amber-800',
            self::Below => 'bg-rose-100 text-rose-700',
        };
    }
}
