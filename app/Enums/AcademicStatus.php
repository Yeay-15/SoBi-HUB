<?php

namespace App\Enums;

enum AcademicStatus: string
{
    case Aktif = 'aktif';
    case Cuti = 'cuti';
    case Lulus = 'lulus';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif', self::Cuti => 'Cuti dengan Izin Tertulis', self::Lulus => 'Lulus',
        };
    }
}
