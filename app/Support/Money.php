<?php

namespace App\Support;

/**
 * Semua aritmetika uang dilakukan dalam sen (integer) agar bebas bug floating-point (D-03).
 */
final class Money
{
    public static function toCents(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value) && preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $value, $m)) {
            $cents = ((int) $m[2]) * 100 + (int) str_pad(substr($m[3] ?? '', 0, 2), 2, '0');

            return $m[1] === '-' ? -$cents : $cents;
        }

        return (int) round(((float) $value) * 100);
    }

    public static function fromCents(int $cents): string
    {
        $abs = abs($cents);

        return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', intdiv($abs, 100), $abs % 100);
    }

    public static function rupiah(string|int|float|null $value): string
    {
        $cents = self::toCents($value);
        $abs = abs($cents);
        $text = ($cents < 0 ? '-' : '').'Rp '.number_format(intdiv($abs, 100), 0, ',', '.');

        return $abs % 100 ? $text.','.sprintf('%02d', $abs % 100) : $text;
    }

    /**
     * Total satu baris rincian dalam sen: jumlah (maks. 2 desimal) x harga satuan, dibulatkan setengah ke atas.
     * Aritmetika integer (jumlah dalam perseratus) agar tidak kena galat floating-point.
     */
    public static function lineTotal(string|int|float|null $quantity, string|int|float|null $unitPrice): int
    {
        return intdiv(self::toCents($quantity) * self::toCents($unitPrice) + 50, 100);
    }

    /** Jumlah item untuk tampilan: "2" bukan "2.00"; "1,5" bukan "1.50". */
    public static function qty(string|int|float|null $quantity): string
    {
        $cents = self::toCents($quantity);
        $frac = $cents % 100;

        return intdiv($cents, 100).($frac ? ','.rtrim(sprintf('%02d', $frac), '0') : '');
    }

    /** Jumlah + satuan untuk tampilan: "2 kg", "1,5 ltr", atau "3" bila tanpa satuan. */
    public static function qtyUnit(string|int|float|null $quantity, ?string $unit): string
    {
        return self::qty($quantity).(($unit ?? '') !== '' ? ' '.$unit : '');
    }

    /**
     * Bagi $cents menjadi $parts bagian. Bagian terakhir menyerap sisa pembulatan,
     * sehingga array_sum(hasil) === $cents selalu terpenuhi.
     *
     * @return int[]
     */
    public static function split(int $cents, int $parts): array
    {
        if ($parts < 1) {
            return [];
        }

        $base = intdiv($cents, $parts);
        $result = array_fill(0, $parts, $base);
        $result[$parts - 1] = $cents - $base * ($parts - 1);

        return $result;
    }
}
