<?php

namespace App\Services;

use App\Models\Profile;
use App\Support\Money;

/**
 * Pre-Flight Readiness Checklist (PRD Modul 7). Status item: ok | warn | fail | na.
 * Hanya `fail` yang menghalangi status "Siap Submit".
 */
class ReadinessChecklistService
{
    /** @return array{items: array<int, array{key: string, label: string, status: string, detail: string}>, can_ready: bool} */
    public function check(Profile $profile, array $data): array
    {
        $items = [
            $this->identity($profile),
            $this->balance($data),
            ...$this->receipts($data),
            ...$this->activities($data),
            $this->academic($data),
        ];

        return [
            'items' => $items,
            'can_ready' => collect($items)->doesntContain(fn ($i) => $i['status'] === 'fail'),
        ];
    }

    private function item(string $key, string $label, string $status, string $detail = ''): array
    {
        return compact('key', 'label', 'status', 'detail');
    }

    private function identity(Profile $p): array
    {
        $required = ['name' => 'Nama', 'nim' => 'NIM', 'program_study' => 'Program studi', 'university' => 'Perguruan tinggi', 'cohort_year' => 'Angkatan'];
        $optional = ['faculty' => 'Fakultas'];

        $missingReq = collect($required)->filter(fn ($l, $f) => blank($p->$f))->values()->all();
        $missingOpt = collect($optional)->filter(fn ($l, $f) => blank($p->$f))->values()->all();

        return match (true) {
            $missingReq !== [] => $this->item('identity', 'Identitas lengkap', 'fail', 'Belum diisi: '.implode(', ', $missingReq).'. Lengkapi di Pengaturan.'),
            $missingOpt !== [] => $this->item('identity', 'Identitas lengkap', 'warn', 'Disarankan diisi: '.implode(', ', $missingOpt).'.'),
            default => $this->item('identity', 'Identitas lengkap', 'ok'),
        };
    }

    private function balance(array $data): array
    {
        $b = $data['finance']['balance_end'];
        $negative = [];
        if (Money::toCents($b['living']) < 0) {
            $negative[] = 'Biaya Hidup '.Money::rupiah($b['living']);
        }
        if (Money::toCents($b['ukt']) < 0) {
            $negative[] = 'UKT/SPP '.Money::rupiah($b['ukt']);
        }

        return $negative
            ? $this->item('balance', 'Saldo tidak minus', 'fail', 'Saldo akhir periode minus: '.implode('; ', $negative).'. Periksa dana masuk/pengeluaran.')
            : $this->item('balance', 'Saldo tidak minus', 'ok');
    }

    private function receipts(array $data): array
    {
        $all = array_merge($data['finance']['living']['rows'], $data['finance']['ukt']['rows']);
        $pending = count(array_filter($all, fn ($r) => $r['receipt_status'] === 'pending'));

        $out = [];
        $out[] = $all === []
            ? $this->item('tx', 'Pengeluaran tercatat', 'warn', 'Belum ada pengeluaran pada periode ini.')
            : $this->item('tx', 'Pengeluaran tercatat', 'ok', count($all).' transaksi.');
        $out[] = $pending > 0
            ? $this->item('receipts', 'Bukti tiap transaksi', 'fail', "$pending transaksi masih \"Menunggu Struk\". Unggah struk atau pilih Nota Mandiri.")
            : $this->item('receipts', 'Bukti tiap transaksi', 'ok');

        return $out;
    }

    private function activities(array $data): array
    {
        $acts = $data['activities'];
        $green = count(array_filter($acts, fn ($a) => $a['is_green']));
        $sobiPhotos = 0;
        foreach ($acts as $a) {
            $sobiPhotos += count(array_filter($a['photos'], fn ($p) => $p['sobi'] && $p['slot'] === 'photo'));
        }

        $out = [];
        $out[] = $acts === []
            ? $this->item('activities', 'Minimal 1 kegiatan', 'fail', 'Belum ada kegiatan pada periode ini.')
            : $this->item('activities', 'Minimal 1 kegiatan', 'ok', count($acts).' kegiatan.');
        $out[] = $green === 0
            ? $this->item('green', 'Aksi lingkungan (Green Initiative)', 'warn', 'Belum ada Aksi SoBi / DEB SoBi / Volunteering.')
            : $this->item('green', 'Aksi lingkungan (Green Initiative)', 'ok', "$green kegiatan.");
        $out[] = match (true) {
            $acts === [] => $this->item('sobi', 'Foto beratribut Sobat Bumi', 'na', 'Tidak ada kegiatan.'),
            $sobiPhotos === 0 => $this->item('sobi', 'Foto beratribut Sobat Bumi', 'warn', 'Belum ada foto yang dicentang "Menggunakan Atribut Sobat Bumi".'),
            default => $this->item('sobi', 'Foto beratribut Sobat Bumi', 'ok', "$sobiPhotos foto."),
        };

        return $out;
    }

    private function academic(array $data): array
    {
        $label = 'KRS & KHS (pergantian semester)';
        $ac = $data['academic'];

        if (! $ac['required']) {
            return $this->item('academic', $label, 'na', 'Tidak diwajibkan untuk periode ini.');
        }
        if ($ac['records'] === []) {
            return $this->item('academic', $label, 'fail', 'Belum ada data semester untuk periode ini. Tambahkan di menu Akademik.');
        }

        $missing = [];
        foreach ($ac['records'] as $r) {
            foreach ($r['docs'] as $doc) {
                if (in_array($doc['slot'], ['krs', 'khs'], true) && $doc['files'] === []) {
                    $missing[] = "{$doc['label']} semester {$r['semester_no']}";
                }
            }
        }

        return $missing
            ? $this->item('academic', $label, 'fail', 'Belum diunggah: '.implode(', ', $missing).'.')
            : $this->item('academic', $label, 'ok');
    }
}
