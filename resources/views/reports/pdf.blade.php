@use('App\Support\Money')
@php $fmt = fn ($s) => \Illuminate\Support\Carbon::parse($s)->format('d/m/Y'); @endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 22mm 16mm 20mm 16mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
        }

        h1 {
            font-size: 15pt;
            margin: 0 0 2mm;
            color: #047857;
        }

        h2 {
            font-size: 11pt;
            margin: 6mm 0 2mm;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 1mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 1.2mm 1.5mm;
            text-align: left;
            vertical-align: top;
        }

        thead th {
            background: #f1f5f9;
            font-size: 8.5pt;
            border-bottom: 1px solid #cbd5e1;
        }

        tbody td {
            border-bottom: 1px solid #e2e8f0;
            font-size: 8.5pt;
        }

        .r {
            text-align: right;
            white-space: nowrap;
        }

        .muted {
            color: #64748b;
        }

        tr.item td {
            font-size: 8.5px;
            color: #475569;
            background: #f8fafc;
        }

        .box {
            background: #f8fafc;
            padding: 2mm 3mm;
            margin-bottom: 2mm;
        }

        .photo {
            display: inline-block;
            width: 48%;
            vertical-align: top;
            margin: 0 1% 3mm 0;
        }

        .photo img {
            max-width: 100%;
            max-height: 62mm;
        }

        .cap {
            font-size: 8pt;
            color: #475569;
        }

        .pre {
            white-space: pre-line;
        }

        .break {
            page-break-before: always;
        }

        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8pt;
            color: #94a3b8;
        }

        .footer:after {
            content: "Halaman " counter(page);
        }
    </style>
</head>

<body>
    <div class="footer">{{ $title }} - {{ $d['identity']['name'] }} · </div>

    <h1>{{ $d['meta']['type_label'] }}</h1>
    <p class="muted" style="margin:0 0 3mm">{{ $d['meta']['period_label'] }}</p>

    <table>
        <tr>
            <td style="width:32%">Nama</td>
            <td>: {{ $d['identity']['name'] }}</td>
        </tr>
        <tr>
            <td>NIM</td>
            <td>: {{ $d['identity']['nim'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>Program Studi</td>
            <td>: {{ $d['identity']['program_study'] }}@if ($d['identity']['faculty'])
                    , {{ $d['identity']['faculty'] }}
                @endif
            </td>
        </tr>
        <tr>
            <td>Perguruan Tinggi</td>
            <td>: {{ $d['identity']['university'] }}</td>
        </tr>
        <tr>
            <td>Angkatan / Status</td>
            <td>: {{ $d['identity']['cohort_year'] }}@if (!empty($d['identity']['batch_name']))
                    ({{ $d['identity']['batch_name'] }})
                @endif / {{ $d['identity']['academic_status'] ?? '-' }}</td>
        </tr>
    </table>

    <h2>A. Ringkasan Keuangan</h2>
    <table>
        <tr>
            <td style="width:55%">Pengeluaran Biaya Hidup @if (Money::toCents($d['finance']['living']['allocated']) > 0)
                    <span class="muted">(plafon {{ Money::rupiah($d['finance']['living']['allocated']) }})</span>
                @endif
            </td>
            <td class="r">{{ Money::rupiah($d['finance']['living']['total']) }}</td>
        </tr>
        <tr>
            <td>Pengeluaran UKT / SPP</td>
            <td class="r">{{ Money::rupiah($d['finance']['ukt']['total']) }}</td>
        </tr>
        <tr>
            <td>Sisa dana akhir periode - Biaya Hidup</td>
            <td class="r">{{ Money::rupiah($d['finance']['balance_end']['living']) }}</td>
        </tr>
        <tr>
            <td>Sisa dana akhir periode - UKT / SPP</td>
            <td class="r">{{ Money::rupiah($d['finance']['balance_end']['ukt']) }}</td>
        </tr>
    </table>
    @if (trim($sections['keuangan'] ?? '') !== '')
        <p class="pre">{{ $sections['keuangan'] }}</p>
    @endif

    @foreach (['living' => 'B. Rincian Biaya Hidup', 'ukt' => 'C. Rincian UKT / SPP'] as $pocket => $title2)
        <h2>{{ $title2 }}</h2>
        @if ($d['finance'][$pocket]['rows'] === [])
            <p class="muted">Tidak ada transaksi pada periode ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th class="r">Nominal</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($d['finance'][$pocket]['rows'] as $i => $r)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $fmt($r['date']) }}</td>
                            <td>{{ $r['category'] }}</td>
                            <td>{{ $r['description'] }}@if ($r['merchant'])
                                    <span class="muted">({{ $r['merchant'] }})</span>
                                @endif
                            </td>
                            <td class="r">{{ Money::rupiah($r['amount']) }}</td>
                            <td>{{ $r['receipt'] }}</td>
                        </tr>
                        @foreach ($r['items'] ?? [] as $it) {{-- snapshot lama tidak punya kunci items --}}
                            <tr class="item">
                                <td></td>
                                <td></td>
                                <td>{{ $it['category'] }}</td>
                                <td>- {{ $it['name'] }} <span class="muted">({{ Money::qtyUnit($it['quantity'], $it['unit'] ?? null) }} x {{ Money::rupiah($it['unit_price']) }})</span></td>
                                <td class="r">{{ Money::rupiah($it['line_total']) }}</td>
                                <td></td>
                            </tr>
                        @endforeach
                    @endforeach
                    <tr>
                        <td colspan="4" class="r"><strong>Total</strong></td>
                        <td class="r"><strong>{{ Money::rupiah($d['finance'][$pocket]['total']) }}</strong></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        @endif
    @endforeach

    <h2>D. Kegiatan & Pengembangan Diri</h2>
    @if (trim($sections['kegiatan'] ?? '') !== '')
        <p class="pre">{{ $sections['kegiatan'] }}</p>
    @endif
    @foreach ($d['activities'] as $a)
        @php $shown = collect($a['photos'])->filter(fn ($p) => isset($photos[$p['id']])); @endphp
        @if ($shown->isNotEmpty())
            <div class="box"><strong>{{ $a['title'] }}</strong> <span class="muted">· {{ $a['type_label'] }} ·
                    {{ $fmt($a['start']) }}</span></div>
            @foreach ($shown as $p)
                <div class="photo"><img src="{{ $photos[$p['id']] }}" alt="">
                    <div class="cap">{{ $p['caption'] ?: $p['name'] }}@if ($p['sobi'])
                            · atribut Sobat Bumi
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    @endforeach

    @if ($d['academic']['records'] || trim($sections['akademik'] ?? '') !== '')
        <h2>E. Perkembangan Akademik</h2>
        @if (trim($sections['akademik'] ?? '') !== '')
            <p class="pre">{{ $sections['akademik'] }}</p>
        @endif
    @endif
    @if (trim($sections['catatan'] ?? '') !== '')
        <h2>F. Kendala / Catatan</h2>
        <p class="pre">{{ $sections['catatan'] }}</p>
    @endif

    @foreach ($appendix as $i => $item)
        <div class="break"></div>
        <p class="cap"><strong>Lampiran {{ $i + 1 }}</strong> - {{ $item['label'] }}</p>
        <img src="{{ $item['uri'] }}" alt="" style="max-width:100%; max-height:230mm">
    @endforeach
</body>

</html>
