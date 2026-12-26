@extends('layouts.app')
@section('title', $report->title())
@section('content')
    @use('App\Support\Money')
    @use('App\Enums\ReportStatus')
    @use('App\Enums\ReceiptStatus')
    @php
        $locked = $report->isLocked();
        $icon = [
            'ok' => ['check-circle', 'text-emerald-600'],
            'warn' => ['alert', 'text-amber-500'],
            'fail' => ['x-circle', 'text-rose-600'],
            'na' => ['minus-circle', 'text-slate-400'],
        ];
        $fmt = fn($s) => \Illuminate\Support\Carbon::parse($s)->format('d/m/Y');
        $initials = collect(preg_split('/\s+/', trim($d['identity']['name'])))->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp

    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('reports.index') }}" class="mb-1 inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-brand-700"><x-icon name="arrow-left" class="h-3.5 w-3.5" /> Semua laporan</a>
            <h1 class="text-xl font-bold">{{ $report->title() }}</h1>
        </div>
        <span
            class="rounded-full px-3 py-1 text-xs font-medium {{ $report->status->badgeClass() }}">{{ $report->status->label() }}</span>
    </div>

    @if ($locked)
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="lock" class="inline h-4 w-4 align-[-3px]" /> Data dibekukan pada
            {{ \Illuminate\Support\Carbon::parse($report->snapshot_json['taken_at'])->format('d/m/Y H:i') }}.
            Perubahan data sumber setelah ini tidak memengaruhi laporan.
            @if ($report->submission_notes)
                <p class="mt-1 text-brand-700">Catatan: {{ $report->submission_notes }}</p>
            @endif
        </div>
    @endif

    @if ($check)
        @php
            $tone = [
                'ok' => ['row' => 'bg-emerald-50 ring-emerald-100', 'chip' => 'bg-emerald-100 text-emerald-700', 'badge' => 'bg-emerald-100 text-emerald-800', 'label' => 'Terpenuhi'],
                'warn' => ['row' => 'bg-amber-50 ring-amber-100', 'chip' => 'bg-amber-100 text-amber-700', 'badge' => 'bg-amber-100 text-amber-800', 'label' => 'Disarankan'],
                'fail' => ['row' => 'bg-rose-50 ring-rose-100', 'chip' => 'bg-rose-100 text-rose-700', 'badge' => 'bg-rose-100 text-rose-800', 'label' => 'Wajib diperbaiki'],
                'na' => ['row' => 'bg-slate-50 ring-slate-100', 'chip' => 'bg-slate-200 text-slate-500', 'badge' => 'bg-slate-200 text-slate-600', 'label' => 'Tidak wajib'],
            ];
            $okCount = collect($check['items'])->where('status', 'ok')->count();
            $scope = collect($check['items'])->where('status', '!=', 'na')->count();
            $pct = $scope > 0 ? (int) round($okCount / $scope * 100) : 100;
        @endphp
        <section class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icon name="check-circle" class="h-4 w-4" /></span>
                    <h2 class="font-semibold">Checklist Kesiapan</h2>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $okCount }} dari {{ $scope }} terpenuhi</span>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
                <div class="h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500" style="width: {{ $pct }}%"></div>
            </div>

            <ul class="mt-3 space-y-2">
                @foreach ($check['items'] as $i)
                    @php $t = $tone[$i['status']]; @endphp
                    <li class="flex items-start gap-3 rounded-xl p-3 ring-1 {{ $t['row'] }}">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $t['chip'] }}"><x-icon :name="$icon[$i['status']][0]" class="h-4 w-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">{{ $i['label'] }}</p>
                            @if ($i['detail'])
                                <p class="mt-0.5 text-xs text-slate-600">{{ $i['detail'] }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $t['badge'] }}">{{ $t['label'] }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-3 flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-medium {{ $check['can_ready'] ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-100' : 'bg-rose-50 text-rose-800 ring-1 ring-rose-100' }}">
                <x-icon :name="$check['can_ready'] ? 'check-circle' : 'x-circle'" class="h-5 w-5 shrink-0" />
                {{ $check['can_ready'] ? 'Tidak ada item bermasalah, laporan boleh ditandai Siap Submit.' : 'Ada item berstatus "Wajib diperbaiki" yang harus diselesaikan sebelum Siap Submit.' }}
            </div>
        </section>
    @endif

    {{-- Pratinjau --}}
    <section class="mb-4 space-y-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        <div class="flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icon name="file" class="h-4 w-4" /></span>
            <h2 class="font-semibold">Pratinjau</h2>
        </div>

        {{-- Identitas --}}
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/70 bg-gradient-to-br from-white via-brand-50 to-emerald-50 p-4 pb-5">
            <div class="flex items-center gap-3">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white shadow-sm">{{ $initials }}</span>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold text-slate-900">{{ $d['identity']['name'] }}</p>
                    <p class="text-xs font-medium tracking-wide text-slate-500">NIM {{ $d['identity']['nim'] ?? '-' }}</p>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-700">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="cap" class="h-3.5 w-3.5 text-brand-600" /> {{ $d['identity']['program_study'] }}@if ($d['identity']['faculty']), {{ $d['identity']['faculty'] }}@endif</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="bank" class="h-3.5 w-3.5 text-brand-600" /> {{ $d['identity']['university'] }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="calendar" class="h-3.5 w-3.5 text-brand-600" /> Angkatan {{ $d['identity']['cohort_year'] }}@if (!empty($d['identity']['batch_name'])) ({{ $d['identity']['batch_name'] }})@endif</span>
            </div>
            <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-brand-600 via-sky-500 to-emerald-600"></span>
        </div>

        {{-- Ringkasan keuangan --}}
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-100">
                <div class="flex items-center gap-2 text-xs font-medium text-emerald-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><x-icon name="wallet" class="h-4 w-4" /></span>
                    Pengeluaran Biaya Hidup
                </div>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ Money::rupiah($d['finance']['living']['total']) }}</p>
                <p class="mt-0.5 text-xs text-slate-600">Plafon {{ Money::rupiah($d['finance']['living']['allocated']) }} · Sisa akhir periode <strong class="text-slate-800">{{ Money::rupiah($d['finance']['balance_end']['living']) }}</strong></p>
            </div>
            <div class="rounded-2xl bg-indigo-50 p-4 ring-1 ring-indigo-100">
                <div class="flex items-center gap-2 text-xs font-medium text-indigo-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><x-icon name="cap" class="h-4 w-4" /></span>
                    Pengeluaran UKT / SPP
                </div>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ Money::rupiah($d['finance']['ukt']['total']) }}</p>
                <p class="mt-0.5 text-xs text-slate-600">Sisa akhir periode <strong class="text-slate-800">{{ Money::rupiah($d['finance']['balance_end']['ukt']) }}</strong></p>
            </div>
        </div>

        @foreach (['living' => ['Rincian Biaya Hidup', 'wallet', 'bg-emerald-100 text-emerald-700'], 'ukt' => ['Rincian UKT / SPP', 'cap', 'bg-indigo-100 text-indigo-700']] as $pocket => [$title, $ico, $tone])
            <div>
                <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $tone }}"><x-icon :name="$ico" class="h-3.5 w-3.5" /></span>
                    {{ $title }}
                </h3>
                @if ($d['finance'][$pocket]['rows'] === [])
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Tidak ada transaksi.</p>
                @else
                    <div class="overflow-x-auto rounded-2xl ring-1 ring-slate-200">
                        <table class="w-full min-w-[680px] text-left text-sm">
                            <thead class="bg-gradient-to-r from-brand-50 to-emerald-50 text-[11px] font-bold uppercase tracking-wider text-brand-700">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Deskripsi</th>
                                    <th class="px-4 py-3 text-right">Nominal</th>
                                    <th class="px-4 py-3">Bukti</th>
                                </tr>
                            </thead>
                            {{-- satu <tbody> per transaksi: baris item (bila ada rincian belanja) dibuka/ditutup per transaksi --}}
                            @foreach ($d['finance'][$pocket]['rows'] as $r)
                                @php $items = $r['items'] ?? []; @endphp {{-- snapshot lama tidak punya kunci items --}}
                                <tbody class="border-t border-slate-100 first:border-t-0" x-data="{ open: false }">
                                    <tr class="hover:bg-brand-50/50">
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $fmt($r['date']) }}</td>
                                        <td class="px-4 py-3"><span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">{{ $r['category'] }}</span></td>
                                        <td class="px-4 py-3 text-slate-800">
                                            {{ $r['description'] }}
                                            @if ($items !== [])
                                                <button type="button" @click="open = !open" :aria-expanded="open"
                                                        class="ml-1 inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 hover:bg-slate-200">
                                                    {{ count($items) }} item <span x-text="open ? '▴' : '▾'"></span>
                                                </button>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-slate-900">{{ Money::rupiah($r['amount']) }}</td>
                                        <td class="px-4 py-3"><span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ ReceiptStatus::tryFrom($r['receipt_status'])?->badgeClass() ?? 'bg-slate-100 text-slate-600' }}">{{ $r['receipt'] }}</span></td>
                                    </tr>
                                    @foreach ($items as $it)
                                        <tr x-show="open" x-cloak class="bg-slate-50/80 text-xs text-slate-600">
                                            <td></td>
                                            <td class="px-4 py-2">{{ $it['category'] }}</td>
                                            <td class="px-4 py-2">↳ {{ $it['name'] }} <span class="text-slate-400">({{ Money::qtyUnit($it['quantity'], $it['unit'] ?? null) }} × {{ Money::rupiah($it['unit_price']) }})</span></td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right">{{ Money::rupiah($it['line_total']) }}</td>
                                            <td></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                            <tfoot class="border-t border-slate-200 bg-gradient-to-r from-brand-50 to-emerald-50">
                                <tr>
                                    <td colspan="3" class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Total</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900">{{ Money::rupiah($d['finance'][$pocket]['total']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach

        <div>
            <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><x-icon name="leaf" class="h-3.5 w-3.5" /></span>
                Kegiatan
            </h3>
            @forelse ($d['activities'] as $a)
                <div class="mb-2 rounded-xl border-l-4 border-emerald-400 bg-slate-50 p-3 text-sm">
                    <p class="font-semibold text-slate-900">{{ $a['title'] }} <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-slate-500 ring-1 ring-slate-200">{{ $a['type_label'] }}</span></p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $fmt($a['start']) }}@if ($a['end'] && $a['end'] !== $a['start']) – {{ $fmt($a['end']) }}@endif @if ($a['location']) · {{ $a['location'] }}@endif · {{ $a['progress'] }}</p>
                    @if ($a['photos'])
                        <ul class="mt-1.5 space-y-0.5 text-xs text-slate-600">
                            @foreach ($a['photos'] as $ph)
                                <li class="flex items-center gap-1.5"><x-icon name="image" class="h-3.5 w-3.5 shrink-0 text-slate-400" /> {{ $ph['caption'] ?: $ph['name'] }}@if ($ph['sobi'])<span class="text-brand-700">· atribut Sobat Bumi</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Tidak ada kegiatan pada periode ini.</p>
            @endforelse
        </div>

        @if ($d['academic']['records'])
            <div>
                <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-100 text-brand-700"><x-icon name="book" class="h-3.5 w-3.5" /></span>
                    Perkembangan Akademik
                </h3>
                @foreach ($d['academic']['records'] as $r)
                    <div class="mb-2 rounded-xl border-l-4 border-brand-400 bg-slate-50 p-3">
                        <p class="text-sm font-semibold text-slate-900">Semester {{ $r['semester_no'] }} · TA {{ $r['academic_year'] }} · {{ $r['status'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">IPS {{ $r['ips'] ?? '–' }} · IPK {{ $r['ipk'] ?? '–' }}@if ($r['gpa_status']) ({{ $r['gpa_status'] }})@endif</p>
                        <p class="mt-1 text-xs text-slate-500">
                            @foreach ($r['docs'] as $doc){{ $doc['label'] }}: {{ count($doc['files']) ?: '-' }}@if (!$loop->last) · @endif @endforeach
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
        </section>

        {{-- Editor narasi (form sendiri; form lain di luar - D-25) --}}
        <section class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
            <h2 class="font-semibold">Narasi Laporan</h2>
            <p class="mb-3 text-xs text-slate-500">Draf dibuat otomatis dari data harian. Suntingan hanya berlaku untuk laporan
                ini dan tidak mengubah data sumber.</p>
            <form method="POST" action="{{ route('reports.update', $report) }}" class="space-y-3">
                @csrf @method('PUT')
                @foreach ($labels as $key => $label)
                    <label class="block text-sm font-medium">{{ $label }}
                        <textarea name="narrative[{{ $key }}]" rows="{{ $key === 'kegiatan' ? 6 : 3 }}" maxlength="5000"
                            @disabled($locked) class="mt-1 w-full rounded-lg border-slate-300 text-sm disabled:bg-slate-50">{{ old("narrative.$key", $sections[$key] ?? '') }}</textarea>
                    </label>
                @endforeach
                @unless ($locked)
                    <div class="flex justify-end"><button
                            class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan
                            narasi</button></div>
                @endunless
            </form>
            @unless ($locked)
                <form method="POST" action="{{ route('reports.narrative.reset', $report) }}" class="mt-2 text-right">
                    @csrf @method('DELETE')
                    <button class="btn-ghost btn-sm"><x-icon name="refresh" /> Buat ulang draf otomatis</button>
                </form>
            @endunless
        </section>

        {{-- Teks siap salin --}}
        <section class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100" x-data="{ copied: false }">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="font-semibold">Teks Siap Salin</h2>
                <button type="button"
                    class="btn-outline btn-sm"
                    @click="navigator.clipboard.writeText($refs.t.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <span x-show="!copied" class="inline-flex items-center gap-1.5"><x-icon name="copy" /> Salin</span><span x-show="copied" x-cloak class="inline-flex items-center gap-1.5"><x-icon name="check" /> Tersalin</span>
                </button>
            </div>
            <textarea x-ref="t" readonly rows="10"
                class="w-full rounded-lg border-slate-300 bg-slate-50 font-mono text-xs">{{ $copyText }}</textarea>
        </section>

        {{-- Aksi --}}
        <section class="mb-8 space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
            <h2 class="font-semibold">Ekspor & Status</h2>
            <div class="flex flex-wrap items-center gap-2">
                @if ($pdfAvailable)
                    <a href="{{ route('reports.pdf', $report) }}" class="btn-outline"><x-icon name="download" /> PDF</a>
                    <a href="{{ route('reports.pdf', [$report, 'attachments' => 1]) }}" class="btn-outline"><x-icon name="download" /> PDF + lampiran{{ $pdfMergeAvailable ? '' : ' (gambar saja)' }}</a>
                @else
                    <span class="text-xs text-amber-700">PDF: jalankan composer require barryvdh/laravel-dompdf setasign/fpdi</span>
                @endif
                @if ($xlsxAvailable)
                    <a href="{{ route('reports.xlsx', $report) }}" class="btn-outline"><x-icon name="download" /> Excel (.xlsx)</a>
                @else
                    <span class="text-xs text-amber-700">Excel: jalankan composer require phpoffice/phpspreadsheet</span>
                @endif
                @if ($zipAvailable)
                    <a href="{{ route('reports.zip', $report) }}" class="btn-outline"><x-icon name="download" /> Bundle ZIP (teks + CSV + berkas)</a>
                @else
                    <span class="text-xs text-amber-700">ZIP butuh ekstensi PHP zip di image container.</span>
                @endif
            </div>

            @if ($report->status === ReportStatus::Ready)
                <form method="POST" action="{{ route('reports.status', $report) }}" class="space-y-2 border-t border-slate-100 pt-3">@csrf
                    <input type="hidden" name="to" value="submitted">
                    <label class="block text-sm font-medium">Catatan submit
                        <input type="text" name="submission_notes" maxlength="2000"
                            class="mt-1 w-full rounded-lg border-slate-300"
                            placeholder="mis. dikirim lewat portal Sobat Bumi">
                    </label>
                    <button class="inline-flex items-center gap-2 bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="send" /> Tandai Sudah Dilaporkan (bekukan data)</button>
                </form>
            @endif

            @unless ($locked)
                <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                    @if ($report->status === ReportStatus::Draft)
                        <form method="POST" action="{{ route('reports.status', $report) }}">@csrf
                            <input type="hidden" name="to" value="ready">
                            <button class="inline-flex items-center gap-2 bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="check-circle" /> Tandai Siap Submit</button>
                        </form>
                    @elseif ($report->status === ReportStatus::Ready)
                        <form method="POST" action="{{ route('reports.status', $report) }}">@csrf
                            <input type="hidden" name="to" value="draft">
                            <button class="btn-ghost"><x-icon name="undo" /> Kembalikan ke Draft</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('reports.destroy', $report) }}" class="ml-auto"
                        onsubmit="return confirm('Hapus draf laporan ini?')">@csrf @method('DELETE')
                        <button class="btn-danger"><x-icon name="trash" /> Hapus draf</button>
                    </form>
                </div>
            @endunless
        </section>
    @endsection
