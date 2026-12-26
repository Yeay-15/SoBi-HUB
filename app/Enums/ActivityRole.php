<?php

namespace App\Enums;

enum ActivityRole: string
{
    case Peserta = 'peserta';
    case Panitia = 'panitia';
    case Ketua = 'ketua';
    case Relawan = 'relawan';
    case Pemateri = 'pemateri';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
