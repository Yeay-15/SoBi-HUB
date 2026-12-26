<?php

namespace App\Enums;

enum ActivityType: string
{
    case Org = 'org';
    case Achievement = 'achievement';
    case Ccb = 'ccb';
    case AksiSobi = 'aksi_sobi';
    case DebSobi = 'deb_sobi';
    case Volunteer = 'volunteer';

    public function label(): string
    {
        return match ($this) {
            self::Org => 'Kampus / Organisasi / Kepanitiaan',
            self::Achievement => 'Prestasi & Kompetisi',
            self::Ccb => 'Capacity & Character Building',
            self::AksiSobi => 'Green Initiative - Aksi SoBi',
            self::DebSobi => 'Green Initiative - DEB SoBi',
            self::Volunteer => 'Green Initiative - Volunteering',
        };
    }

    public function isGreen(): bool
    {
        return in_array($this, [self::AksiSobi, self::DebSobi, self::Volunteer], true);
    }
}
