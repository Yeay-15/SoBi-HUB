<?php

namespace App\Enums;

enum ArchiveFolder: string
{
    case Keuangan = 'keuangan';
    case Akademik = 'akademik';
    case Kegiatan = 'kegiatan';
    case Resmi = 'resmi';

    public function label(): string
    {
        return match ($this) {
            self::Keuangan => 'Keuangan',
            self::Akademik => 'Akademik',
            self::Kegiatan => 'Kegiatan',
            self::Resmi => 'SK & Resmi',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Keuangan => 'wallet', self::Akademik => 'cap', self::Kegiatan => 'leaf', self::Resmi => 'file',
        };
    }
}
