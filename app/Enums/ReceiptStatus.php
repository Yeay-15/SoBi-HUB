<?php

namespace App\Enums;

enum ReceiptStatus: string
{
    case Attached = 'attached';
    case Pending = 'pending';
    case SelfDeclared = 'self_declared';

    public function label(): string
    {
        return match ($this) {
            self::Attached => 'Ada Struk',
            self::Pending => 'Menunggu Struk',
            self::SelfDeclared => 'Nota Mandiri',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Attached => 'bg-emerald-100 text-emerald-700',
            self::Pending => 'bg-amber-100 text-amber-800',
            self::SelfDeclared => 'bg-slate-100 text-slate-600',
        };
    }
}
