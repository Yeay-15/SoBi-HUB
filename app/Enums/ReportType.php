<?php

namespace App\Enums;

enum ReportType: string
{
    case Monthly = 'monthly';
    case Semester = 'semester';
    case Annual = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Laporan Bulanan',
            self::Semester => 'Laporan Semesteran',
            self::Annual => 'Rekap Tahunan',
        };
    }
}
