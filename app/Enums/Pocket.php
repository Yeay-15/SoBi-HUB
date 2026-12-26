<?php

namespace App\Enums;

enum Pocket: string
{
    case Ukt = 'ukt';
    case Living = 'living';
    case Program = 'program';

    public function label(): string
    {
        return match ($this) {
            self::Ukt => 'UKT / SPP',
            self::Living => 'Biaya Hidup',
            self::Program => 'Program Lingkungan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Ukt => 'bg-indigo-100 text-indigo-700',
            self::Living => 'bg-emerald-100 text-emerald-700',
            self::Program => 'bg-amber-100 text-amber-700',
        };
    }
}
