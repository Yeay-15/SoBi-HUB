@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@use('App\Support\Money')
@php
    $m = $s['month'];
    $bar = ['none' => 'bg-slate-300', 'saving' => 'bg-emerald-500', 'warning' => 'bg-amber-500', 'overbudget' => 'bg-rose-500'][$m['status']];
    $statusText = ['none' => 'Belum ada plafon bulan ini', 'saving' => 'Hemat - di bawah plafon', 'warning' => 'Waspada - mendekati plafon', 'overbudget' => 'Overbudget - melebihi plafon'][$m['status']];
    $inCents = Money::toCents($s['total_in']);
    $outCents = Money::toCents($s['total_out']);
    $usedPct = $inCents > 0 ? min(100, (int) round($outCents / $inCents * 100)) : 0;
    $palette = ['#0b66b0', '#3fa34d', '#19a1d6', '#f2a413', '#8b5cf6', '#e24b5b', '#14b8a6', '#94a3b8'];
    $stops = [];
    $acc = 0;
    $lastIdx = count($charts['categories']) - 1;
    foreach ($charts['categories'] as $i => $c) {
        $from = $acc;
        $acc = $i === $lastIdx ? 100 : min(100, $acc + $c['percent']);
        $stops[] = $palette[$i % count($palette)].' '.$from.'% '.$acc.'%';
    }
    $donut = $stops === [] ? '#e7f0f8' : 'conic-gradient('.implode(', ', $stops).')';
    $pace = $charts['pace'];
    $gpa = $charts['gpa'];
    $paceTone = ['none' => 'text-slate-500', 'saving' => 'text-emerald-700', 'warning' => 'text-amber-700', 'overbudget' => 'text-rose-700'][$pace['status']];
    $paceText = ['none' => 'Belum ada plafon bulan ini', 'saving' => 'Laju aman - proyeksi di bawah plafon', 'warning' => 'Waspada - proyeksi melebihi plafon', 'overbudget' => 'Sudah melebihi plafon'][$pace['status']];
@endphp

<section class="hero mb-6">
    <svg class="hero-leaf" viewBox="0 0 320 240" fill="none" aria-hidden="true">
        <path d="M250 20c-40 10-70 50-70 100 45-5 80-45 70-100Z" fill="#3fa34d" opacity=".14"/>
        <path d="M300 90c-50-10-90 20-105 70 50 10 100-20 105-70Z" fill="#0b66b0" opacity=".12"/>
        <path d="M200 150c-40-15-85 0-105 40 45 20 95 5 105-40Z" fill="#19a1d6" opacity=".14"/>
        <path d="M240 190c-20-20-5-50 25-60 15 30 0 55-25 60Z" fill="#e24b5b" opacity=".12"/>
    </svg>
    <p class="eyebrow"><span class="inline-block h-2 w-2 rounded-full bg-brand-600"></span> Dashboard</p>
    <h1 class="mt-2">Halo, {{ \Illuminate\Support\Str::words($profile->name, 2, '') }}.</h1>
    <p class="mt-4 max-w-xl text-base text-slate-600">Pantau sisa dana, plafon bulanan, akademik, dan laporan beasiswa Anda di satu tempat.
        <span class="block text-sm text-slate-500">{{ $profile->program_study }} · {{ $profile->university }}@if ($profile->batch_name) · {{ $profile->batch_name }}@endif</span></p>
    <div class="mt-5 flex flex-wrap gap-3">
        <a href="{{ route('transactions.create') }}" class="bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">+ Catat Pengeluaran</a>
        <a href="{{ route('funding.create') }}" class="border border-brand-600 bg-white/70 px-5 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">+ Catat Dana Masuk</a>
    </div>
</section>

<section class="mb-4 flex flex-wrap items-center gap-3 rounded-2xl p-4 shadow-sm ring-1 {{ $deadline['overdue'] ? 'bg-rose-50 ring-rose-200' : 'bg-white ring-slate-100' }}">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $deadline['overdue'] ? 'bg-rose-100 text-rose-600' : 'bg-brand-50 text-brand-600' }}"><x-icon name="calendar" class="h-5 w-5"/></span>
    <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Laporan Bulanan - {{ $deadline['label'] }}</p>
        <p class="mt-0.5 font-bold {{ $deadline['overdue'] ? 'text-rose-700' : 'text-slate-900' }}">
            @if ($deadline['overdue']) Terlambat {{ abs($deadline['days']) }} hari (jatuh tempo {{ $deadline['due']->format('d/m/Y') }})
            @elseif ($deadline['days'] === 0) Jatuh tempo hari ini
            @else Jatuh tempo {{ $deadline['days'] }} hari lagi ({{ $deadline['due']->format('d/m/Y') }}) @endif
        </p>
        <p class="mt-1 text-sm text-slate-600">Status: {{ $deadline['report']?->status->label() ?? 'Belum dibuat' }}</p>
    </div>
    @if ($deadline['report'])
        <a href="{{ route('reports.show', $deadline['report']) }}" class="shrink-0 bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Buka laporan</a>
    @else
        <a href="{{ route('reports.index') }}" class="shrink-0 bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Buat laporan</a>
    @endif
</section>

@if ($progress['reminder'])
    <section class="mb-4 flex items-start gap-3 rounded-2xl bg-sky-50 p-4 text-sm ring-1 ring-sky-200" role="status">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><x-icon name="book" class="h-5 w-5"/></span>
        <div>
            <p class="font-semibold text-sky-900">Pengingat pergantian semester</p>
            <p class="mt-0.5 text-sky-900">{{ $progress['reminder']['text'] }}
                </p>
            <a class="btn-outline btn-sm mt-2" href="{{ $progress['reminder']['url'] }}">{{ $progress['reminder']['label'] }} <x-icon name="arrow-right" /></a>
        </div>
    </section>
@endif

{{-- Kartu angka utama --}}
<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
        <div class="flex items-start justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Sisa Dana Sobat Bumi</p>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="wallet" class="h-4 w-4"/></span>
        </div>
        <p class="mt-2 text-xl font-extrabold tracking-tight {{ Money::toCents($s['total_remaining']) < 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ Money::rupiah($s['total_remaining']) }}</p>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Dana terpakai" aria-valuenow="{{ $usedPct }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full bg-brand-500" style="width: {{ $usedPct }}%"></div>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Masuk {{ Money::rupiah($s['total_in']) }} · Keluar {{ Money::rupiah($s['total_out']) }} · terpakai {{ $usedPct }}%</p>
    </div>

    <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
        <div class="flex items-start justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sisa Pos Biaya Hidup</p>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="leaf" class="h-4 w-4"/></span>
        </div>
        <p class="mt-2 text-xl font-extrabold tracking-tight {{ Money::toCents($s['living_remaining']) < 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ Money::rupiah($s['living_remaining']) }}</p>
        <p class="mt-3 text-xs text-slate-500">
            Estimasi runway:
            <strong class="text-slate-700">{{ $s['runway_months'] === null ? 'belum cukup data' : number_format($s['runway_months'], 1, ',', '.').' bulan' }}</strong>
        </p>
    </div>

    <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
        <div class="flex items-start justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sisa Pos UKT / SPP</p>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><x-icon name="bank" class="h-4 w-4"/></span>
        </div>
        <p class="mt-2 text-xl font-extrabold tracking-tight {{ Money::toCents($s['ukt_remaining']) < 0 ? 'text-rose-600' : 'text-indigo-700' }}">{{ Money::rupiah($s['ukt_remaining']) }}</p>
        <p class="mt-3 text-xs text-slate-500">Dipisah dari biaya hidup harian.</p>
    </div>

    <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
        <div class="flex items-start justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Realisasi vs Plafon - {{ $m['label'] }}</p>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><x-icon name="gauge" class="h-4 w-4"/></span>
        </div>
        <p class="mt-2 text-xl font-extrabold tracking-tight text-slate-900">{{ Money::rupiah($m['realized']) }} <span class="text-xs font-medium text-slate-500">/ {{ Money::rupiah($m['ceiling']) }}</span></p>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $m['percent'] }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $m['percent'] }}%"></div>
        </div>
        <p class="mt-1.5 text-xs text-slate-600">{{ $statusText }}@if ($m['status'] !== 'none') · sisa {{ Money::rupiah($m['remaining']) }}@endif</p>
        @if (Money::toCents($m['carry_over']) !== 0)
            <p class="text-xs text-slate-400">Termasuk carry-over {{ Money::rupiah($m['carry_over']) }}</p>
        @endif
    </div>
</div>

{{-- Grafik baris 1 --}}
<div class="mt-4 grid gap-3 lg:grid-cols-2">
    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <h2 class="font-bold">Plafon vs Realisasi - {{ count($charts['trend']) }} Bulan (Biaya Hidup)</h2>
        <p class="text-xs text-slate-500">Batang abu = plafon, batang berwarna = realisasi.</p>
        @if ($charts['trend_empty'])
            <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada plafon atau pengeluaran Biaya Hidup pada rentang ini.</p>
        @else
            @php $barColor = ['none' => 'bg-slate-300', 'saving' => 'bg-emerald-500', 'warning' => 'bg-amber-500', 'overbudget' => 'bg-rose-500']; @endphp
            <div class="relative mt-4">
                <div class="pointer-events-none absolute inset-x-0 top-0 flex h-44 flex-col justify-between" aria-hidden="true">
                    @foreach (range(1, 4) as $g)<div class="border-t border-dashed border-slate-200"></div>@endforeach
                </div>
                <div class="relative flex h-44 items-stretch gap-2" role="img" aria-label="Grafik batang plafon dan realisasi Biaya Hidup per bulan">
                    @foreach ($charts['trend'] as $t)
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex flex-1 items-end justify-center gap-1">
                                <div class="w-3 rounded-t bg-slate-300 sm:w-5" style="height: {{ $t['allocated_h'] }}%" title="Plafon {{ $t['full_label'] }}: {{ Money::rupiah($t['allocated']) }}"></div>
                                <div class="w-3 rounded-t sm:w-5 {{ $barColor[$t['status']] }}" style="height: {{ $t['realized_h'] }}%" title="Realisasi {{ $t['full_label'] }}: {{ Money::rupiah($t['realized']) }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1 flex gap-2">
                    @foreach ($charts['trend'] as $t)<p class="min-w-0 flex-1 text-center text-xs font-medium text-slate-500">{{ $t['label'] }}</p>@endforeach
                </div>
            </div>
            <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                <span><span class="mr-1 inline-block h-2 w-2 rounded-sm bg-slate-300"></span>Plafon</span>
                <span><span class="mr-1 inline-block h-2 w-2 rounded-sm bg-emerald-500"></span>Hemat</span>
                <span><span class="mr-1 inline-block h-2 w-2 rounded-sm bg-amber-500"></span>Waspada</span>
                <span><span class="mr-1 inline-block h-2 w-2 rounded-sm bg-rose-500"></span>Overbudget</span>
            </p>
            <table class="sr-only">
                <caption>Plafon dan realisasi Biaya Hidup per bulan</caption>
                <thead><tr><th>Bulan</th><th>Plafon</th><th>Realisasi</th></tr></thead>
                <tbody>@foreach ($charts['trend'] as $t)<tr><td>{{ $t['full_label'] }}</td><td>{{ Money::rupiah($t['allocated']) }}</td><td>{{ Money::rupiah($t['realized']) }}</td></tr>@endforeach</tbody>
            </table>
        @endif
    </section>

    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <h2 class="font-bold">Laju Pengeluaran - {{ $charts['month_label'] }}</h2>
        <p class="text-xs text-slate-500">Kumulatif Biaya Hidup per hari dibanding laju ideal (plafon dibagi rata).</p>
        @if (! $pace['has_data'])
            <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada plafon atau pengeluaran Biaya Hidup bulan ini.</p>
        @else
            <div class="relative mt-4 ml-1 h-44" role="img" aria-label="Grafik laju pengeluaran kumulatif bulan ini terhadap plafon">
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible">
                    @foreach ([0, 25, 50, 75, 100] as $gy)<line x1="0" x2="100" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#d4e2ee" stroke-width="1" stroke-dasharray="3 3" vector-effect="non-scaling-stroke"/>@endforeach
                    @if ($pace['ceiling_y'] !== null)
                        <line x1="0" y1="100" x2="100" y2="{{ $pace['pace_end_y'] }}" stroke="#7f9cb3" stroke-width="1.5" stroke-dasharray="5 4" vector-effect="non-scaling-stroke"/>
                        <line x1="0" x2="100" y1="{{ $pace['ceiling_y'] }}" y2="{{ $pace['ceiling_y'] }}" stroke="#e24b5b" stroke-width="1.5" vector-effect="non-scaling-stroke"/>
                    @endif
                    @if ($pace['points'] !== '')
                        <polygon points="0,100 {{ $pace['points'] }} {{ $pace['last_x'] }},100" fill="#0b66b0" opacity=".12"/>
                        <polyline points="{{ $pace['points'] }}" fill="none" stroke="#0b66b0" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                    @endif
                </svg>
                @if ($pace['points'] !== '')
                    <span class="absolute h-3 w-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-brand-600 shadow" style="left: {{ $pace['last_x'] }}%; top: {{ $pace['last_y'] }}%"></span>
                @endif
                <span class="absolute right-0 -top-5 text-[11px] font-medium text-rose-600">Plafon {{ Money::rupiah($pace['ceiling']) }}</span>
            </div>
            <div class="mt-1 flex justify-between text-[11px] text-slate-400"><span>1</span><span>{{ (int) ceil($pace['days'] / 2) }}</span><span>{{ $pace['days'] }}</span></div>
            <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                <span><span class="mr-1 inline-block h-0.5 w-3 bg-brand-600 align-middle"></span>Realisasi</span>
                <span><span class="mr-1 inline-block h-0.5 w-3 bg-slate-400 align-middle"></span>Laju ideal</span>
                <span><span class="mr-1 inline-block h-0.5 w-3 bg-rose-500 align-middle"></span>Plafon</span>
            </p>
            <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-[11px] text-slate-500">Terpakai (hari ke-{{ $pace['today'] }})</p><p class="font-bold">{{ Money::rupiah($pace['spent']) }}</p></div>
                <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-[11px] text-slate-500">Proyeksi akhir bulan</p><p class="font-bold">{{ Money::rupiah($pace['projected']) }}</p></div>
            </div>
            <p class="mt-2 text-xs font-medium {{ $paceTone }}">{{ $paceText }}</p>
        @endif
    </section>
</div>

{{-- Grafik baris 2 --}}
<div class="mt-3 grid gap-3 lg:grid-cols-2">
    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <h2 class="font-bold">Pengeluaran per Kategori - {{ $charts['month_label'] }}</h2>
        @if ($charts['categories'] === [])
            <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada pengeluaran bulan ini.</p>
        @else
            <div class="mt-4 flex flex-col items-center gap-5 sm:flex-row">
                <div class="relative h-40 w-40 shrink-0 rounded-full" style="background: {{ $donut }}" role="img" aria-label="Diagram donat pengeluaran per kategori">
                    <div class="absolute inset-[22px] flex flex-col items-center justify-center rounded-full bg-white text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Total</p>
                        <p class="text-sm font-extrabold leading-tight">{{ Money::rupiah($charts['categories_total']) }}</p>
                    </div>
                </div>
                <ul class="w-full min-w-0 space-y-2 text-sm">
                    @foreach ($charts['categories'] as $i => $c)
                        <li class="flex items-center justify-between gap-2">
                            <span class="flex min-w-0 items-center gap-2"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $palette[$i % count($palette)] }}"></span><span class="truncate">{{ $c['name'] }}</span></span>
                            <span class="shrink-0 font-medium">{{ Money::rupiah($c['amount']) }} <span class="text-xs font-normal text-slate-400">{{ $c['percent'] }}%</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="mt-3 text-xs text-slate-500">Total bulan ini: <strong>{{ Money::rupiah($charts['categories_total']) }}</strong> (semua pos)</p>
        @endif
    </section>

    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-bold">Akademik</h2>
            <a class="btn-outline btn-sm" href="{{ route('academic.index') }}"><x-icon name="sliders" /> Kelola</a>
        </div>
        @if ($progress['academic'] === null)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-500"><span>Belum ada data semester.</span> <a class="btn-outline btn-sm" href="{{ route('academic.create') }}"><x-icon name="plus" /> Tambah semester</a></div>
        @else
            @php $a = $progress['academic']; @endphp
            <p class="mt-2 text-sm text-slate-600">{{ $a['label'] }} · {{ $a['status_label'] }}</p>
            <p class="mt-1 text-2xl font-extrabold">IPK {{ $a['ipk'] ?? '-' }}
                @if ($a['gpa'])<span class="ml-1 align-middle rounded-full px-2 py-0.5 text-xs font-semibold {{ $a['gpa']->badgeClass() }}">{{ $a['gpa']->label() }}</span>@endif
            </p>
            <p class="mt-1 text-xs text-slate-500">IPS {{ $a['ips'] ?? '-' }} · {{ $a['sks'] ?? '-' }} SKS · ambang minimal {{ $a['threshold'] }}</p>

            @if ($a['timeline'])
                @php $tl = $a['timeline']; @endphp
                <div class="mt-3 rounded-xl bg-slate-50 p-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700"><x-icon name="calendar" class="h-3.5 w-3.5 text-brand-600" />
                            @if ($tl['state'] === 'running') Semester berjalan
                            @elseif ($tl['state'] === 'upcoming') Semester belum dimulai
                            @else Semester telah berakhir @endif
                        </span>
                        <span class="text-slate-500">
                            @if ($tl['state'] === 'running') Hari ke-{{ $tl['day'] }} dari {{ $tl['total'] }} · sisa {{ $tl['left'] }} hari
                            @elseif ($tl['state'] === 'upcoming') Mulai {{ $tl['days_until'] }} hari lagi
                            @else {{ $tl['total'] }} hari @endif
                        </span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $tl['percent'] }}">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500" style="width: {{ $tl['percent'] }}%"></div>
                    </div>
                </div>
            @endif

            @if ($gpa['has_data'])
                <div class="relative mt-5 ml-7 mr-3 h-28" role="img" aria-label="Grafik tren IPS dan IPK per semester dengan garis ambang minimal beasiswa">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible">
                        @foreach ([0, 25, 50, 75, 100] as $gy)<line x1="0" x2="100" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#d4e2ee" stroke-width="1" stroke-dasharray="3 3" vector-effect="non-scaling-stroke"/>@endforeach
                        <line x1="0" x2="100" y1="{{ $gpa['threshold_y'] }}" y2="{{ $gpa['threshold_y'] }}" stroke="#f2a413" stroke-width="1.5" stroke-dasharray="5 4" vector-effect="non-scaling-stroke"/>
                        @if (count($gpa['ips']) > 1)<polyline points="{{ $gpa['ips_line'] }}" fill="none" stroke="#3fa34d" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>@endif
                        @if (count($gpa['ipk']) > 1)<polyline points="{{ $gpa['ipk_line'] }}" fill="none" stroke="#0b66b0" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>@endif
                    </svg>
                    @foreach ([4, 3, 2, 1, 0] as $yi => $yv)<span class="absolute -left-6 -translate-y-1/2 text-[10px] text-slate-400" style="top: {{ $yi * 25 }}%">{{ $yv }}.0</span>@endforeach
                    @foreach ($gpa['ips'] as $pt)<span class="absolute h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-emerald-500 shadow" style="left: {{ $pt['x'] }}%; top: {{ $pt['y'] }}%" title="IPS {{ $pt['value'] }}"></span>@endforeach
                    @foreach ($gpa['ipk'] as $pt)<span class="absolute h-3 w-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-brand-600 shadow" style="left: {{ $pt['x'] }}%; top: {{ $pt['y'] }}%" title="IPK {{ $pt['value'] }}"></span>@endforeach
                    @foreach ($gpa['labels'] as $lb)<span class="absolute top-full mt-1.5 -translate-x-1/2 text-[11px] font-medium text-slate-500" style="left: {{ $lb['x'] }}%">{{ $lb['label'] }}</span>@endforeach
                </div>
                <p class="mt-7 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                    <span><span class="mr-1 inline-block h-0.5 w-3 bg-brand-600 align-middle"></span>IPK</span>
                    <span><span class="mr-1 inline-block h-0.5 w-3 bg-emerald-500 align-middle"></span>IPS</span>
                    <span><span class="mr-1 inline-block h-0.5 w-3 bg-amber-500 align-middle"></span>Ambang {{ $gpa['threshold'] }}</span>
                </p>
            @endif

            @if ($a['status_mismatch'])
                <p class="mt-3 text-xs text-slate-600">Status kuliah di Pengaturan: <strong>{{ $a['profile_status_label'] }}</strong>, berbeda dengan semester ini ({{ $a['status_label'] }}).
                    <a class="btn-outline btn-sm ml-1" href="{{ route('settings.edit') }}">Periksa</a></p>
            @endif
            @if ($a['below'])
                <p class="mt-3 flex items-start gap-1.5 text-sm text-rose-700"><x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0"/> IPK di bawah ambang beasiswa. Segera konsultasikan dengan pembimbing akademik.</p>
            @endif
        @endif
    </section>
</div>

{{-- Kegiatan & checklist --}}
<div class="mt-3 grid gap-3 lg:grid-cols-2">
    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        @php $k = $progress['activities']; @endphp
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-bold">Kegiatan - {{ $k['month_label'] }}</h2>
            <a class="btn-outline btn-sm" href="{{ route('activities.index') }}"><x-icon name="sliders" /> Kelola</a>
        </div>
        @if ($k['total'] === 0)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-500"><span>Belum ada kegiatan.</span> <a class="btn-outline btn-sm" href="{{ route('activities.create') }}"><x-icon name="plus" /> Catat kegiatan</a></div>
        @else
            <p class="mt-2 flex items-start gap-1.5 text-sm {{ $k['month_count'] === 0 ? 'text-amber-800' : 'text-slate-600' }}">
                @if ($k['month_count'] === 0) <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0"/> Belum ada kegiatan bulan ini (laporan butuh minimal satu).
                @else {{ $k['month_count'] }} kegiatan bulan ini, {{ $k['month_green'] }} Green Initiative. @endif
            </p>
            <ul class="mt-2 divide-y text-sm">
                @foreach ($k['recent'] as $act)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('activities.edit', $act) }}" class="min-w-0 truncate hover:underline">{{ $act->start_date->format('d/m') }} · {{ $act->title }}</a>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $act->progress_status->badgeClass() }}">{{ $act->progress_status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100">
        <h2 class="font-bold">Checklist Kesiapan Cepat</h2>
        @if ($s['pending_count'] === 0)
            <p class="mt-3 flex items-start gap-2 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800"><x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0"/> Semua transaksi sudah memiliki bukti atau nota mandiri.</p>
        @else
            <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><x-icon name="alert" class="h-5 w-5 shrink-0"/>
                <span>{{ $s['pending_count'] }} transaksi belum ada struk.</span>
                <a class="btn-outline btn-sm ml-auto" href="{{ route('transactions.index', ['receipt_status' => 'pending']) }}">Lihat semua <x-icon name="arrow-right" /></a></div>
            <ul class="mt-2 divide-y text-sm">
                @foreach ($s['pending'] as $tx)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('transactions.edit', $tx) }}" class="min-w-0 truncate hover:underline">{{ $tx->tx_date->format('d/m') }} · {{ $tx->description }}</a>
                        <span class="shrink-0 font-medium">{{ Money::rupiah($tx->amount) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
