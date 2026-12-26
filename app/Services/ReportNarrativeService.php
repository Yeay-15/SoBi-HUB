<?php

namespace App\Services;

use App\Models\Report;
use App\Support\Money;
use Illuminate\Support\Carbon;

/** Draf narasi otomatis dari data harian; suntingan per-laporan disimpan di reports.narrative_json. */
class ReportNarrativeService
{
    public const SECTIONS = [
        'keuangan' => 'Ringkasan Keuangan',
        'kegiatan' => 'Kegiatan & Pengembangan Diri',
        'akademik' => 'Perkembangan Akademik',
        'catatan' => 'Kendala / Catatan Tambahan',
    ];

    /** Draf + suntingan tersimpan (suntingan menang). */
    public function sections(Report $report, array $data): array
    {
        $saved = collect($report->narrative_json ?? [])->only(array_keys(self::SECTIONS))->filter(fn ($v) => is_string($v))->all();

        return array_merge($this->draft($data), $saved);
    }

    public function draft(array $data): array
    {
        return [
            'keuangan' => $this->keuangan($data),
            'kegiatan' => $this->kegiatan($data),
            'akademik' => $this->akademik($data),
            'catatan' => '',
        ];
    }

    private function d(string $date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    private function keuangan(array $data): string
    {
        $f = $data['finance'];
        $label = $data['meta']['period_label'];
        $nLiving = count($f['living']['rows']);
        $nUkt = count($f['ukt']['rows']);

        if ($nLiving + $nUkt === 0) {
            return "Pada periode {$label} tidak ada pengeluaran yang tercatat.";
        }

        $text = "Pada periode {$label}, pengeluaran Biaya Hidup tercatat sebesar ".Money::rupiah($f['living']['total'])." ({$nLiving} transaksi)";
        if (Money::toCents($f['living']['allocated']) > 0) {
            $text .= ' dari plafon alokasi '.Money::rupiah($f['living']['allocated']);
        }
        $text .= '.';
        if ($nUkt > 0) {
            $text .= ' Pengeluaran UKT/SPP tercatat sebesar '.Money::rupiah($f['ukt']['total'])." ({$nUkt} transaksi).";
        }

        return $text.' Sisa dana per akhir periode: Biaya Hidup '.Money::rupiah($f['balance_end']['living'])
            .', UKT/SPP '.Money::rupiah($f['balance_end']['ukt']).'.';
    }

    private function kegiatan(array $data): string
    {
        if ($data['activities'] === []) {
            return 'Tidak ada kegiatan yang tercatat pada periode ini.';
        }

        $lines = [];
        foreach ($data['activities'] as $i => $a) {
            $when = $a['end'] && $a['end'] !== $a['start'] ? $this->d($a['start']).' – '.$this->d($a['end']) : $this->d($a['start']);
            $line = ($i + 1).". {$a['title']} ({$a['type_label']})";
            $line .= $a['role'] ? ", sebagai {$a['role']}" : '';
            $line .= ", {$when}";
            $line .= $a['location'] ? ", di {$a['location']}" : '';
            $line .= '.';
            $line .= $a['summary'] ? ' '.trim($a['summary']) : '';
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    private function akademik(array $data): string
    {
        $records = $data['academic']['records'];
        if ($records === []) {
            return $data['academic']['required'] ? 'Data akademik untuk periode ini belum tersedia.' : '';
        }

        return collect($records)->map(function ($r) {
            $t = "Semester {$r['semester_no']} (TA {$r['academic_year']}): status {$r['status']}";
            $t .= $r['sks'] !== null ? ", {$r['sks']} SKS" : '';
            $t .= $r['ips'] !== null ? ', IPS '.number_format((float) $r['ips'], 2, ',', '.') : '';
            $t .= $r['ipk'] !== null ? ', IPK '.number_format((float) $r['ipk'], 2, ',', '.') : '';
            $t .= $r['gpa_status'] ? " ({$r['gpa_status']})" : '';

            return $t.'.';
        })->implode("\n");
    }
}
