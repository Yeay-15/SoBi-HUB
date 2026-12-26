@extends('layouts.app')
@section('title', 'Detail Dana Masuk')
@section('content')
@use('App\Support\Money')
@use('App\Enums\Pocket')
@php
    $allocs = $disbursement->allocations;
    $first = $allocs->first();
    $last = $allocs->last();
    $totalEnvelope = $allocs->sum(fn ($a) => (float) $a->allocated_amount);
@endphp

{{-- Kepala halaman --}}
<section class="hero mb-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="eyebrow"><span class="inline-block h-2 w-2 rounded-full bg-brand-600"></span> Dana Masuk</p>
            <div class="mt-2">
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $disbursement->pocket->badgeClass() }}">{{ $disbursement->pocket->label() }}</span>
            </div>
            <h1 class="mt-2 text-3xl">{{ Money::rupiah($disbursement->amount) }}</h1>
            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-slate-700">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="calendar" class="h-3.5 w-3.5 text-brand-600"/> {{ $disbursement->periodLabel() }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="check-circle" class="h-3.5 w-3.5 text-brand-600"/> Diterima {{ $disbursement->received_at->format('d/m/Y') }}</span>
                @if ($disbursement->destination_account)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 ring-1 ring-slate-200"><x-icon name="bank" class="h-3.5 w-3.5 text-brand-600"/> {{ $disbursement->destination_account }}</span>
                @endif
            </div>
            @if ($disbursement->notes) <p class="mt-3 max-w-xl text-sm text-slate-600">{{ $disbursement->notes }}</p> @endif
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <a href="{{ route('funding.edit', $disbursement) }}" class="btn-outline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                Ubah
            </a>
            <form method="POST" action="{{ route('funding.destroy', $disbursement) }}" onsubmit="return confirm('Hapus dana masuk beserta envelope bulanan dan lampirannya?')">
                @csrf @method('DELETE')
                <button class="btn-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/><path d="M10 11v5M14 11v5"/></svg>
                    Hapus
                </button>
            </form>
        </div>
    </div>
</section>

@if ($disbursement->attachments->isNotEmpty())
    <div class="mb-5">@include('partials.attachments', ['attachments' => $disbursement->attachments, 'deletable' => false])</div>
@endif

@if ($disbursement->pocket === Pocket::Living)
    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-3" data-refresh="summary">
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="calendar" class="h-4 w-4"/></span> Cakupan
            </div>
            <p class="mt-2 text-xl font-bold">{{ $allocs->count() }} bulan</p>
            @if ($first && $last) <p class="text-xs text-slate-500">{{ $first->label() }} – {{ $last->label() }}</p> @endif
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-100">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="wallet" class="h-4 w-4"/></span> Total envelope
            </div>
            <p class="mt-2 text-xl font-bold">{{ Money::rupiah($totalEnvelope) }}</p>
            <p class="text-xs text-slate-500">Plafon virtual seluruh bulan</p>
        </div>
        <div class="rounded-2xl p-4 ring-1 {{ $difference === 0 ? 'bg-white ring-slate-100' : 'bg-amber-50 ring-amber-200' }}">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $difference === 0 ? 'bg-indigo-50 text-indigo-600' : 'bg-amber-100 text-amber-700' }}"><x-icon :name="$difference === 0 ? 'check-circle' : 'alert'" class="h-4 w-4"/></span> Keseimbangan
            </div>
            @if ($difference === 0)
                <p class="mt-2 text-xl font-bold text-brand-700">Seimbang</p>
                <p class="text-xs text-slate-500">Total envelope = nominal pencairan</p>
            @else
                <p class="mt-2 text-xl font-bold text-amber-900">{{ $difference > 0 ? 'Kurang' : 'Lebih' }} {{ Money::rupiah(Money::fromCents(abs($difference))) }}</p>
                <p class="text-xs text-amber-800">Dibanding nominal pencairan (akibat override manual)</p>
            @endif
        </div>
    </div>

    {{-- Envelope bulanan --}}
    <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-100" data-refresh="envelope">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="gauge" class="h-5 w-5"/></span>
            <div>
                <h2 class="font-bold">Envelope Bulanan</h2>
                <p class="text-xs text-slate-500">Plafon virtual per bulan. Ubah nominal lalu simpan untuk override manual.</p>
            </div>
        </div>

        <ul class="mt-4 space-y-2">
            @foreach ($allocs as $a)
                <li data-row="{{ $a->year }}-{{ $a->month }}" class="env-row flex flex-wrap items-center justify-between gap-3 px-4 py-3 {{ $a->is_manual_override ? 'is-manual' : '' }}">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-brand-700 ring-1 ring-slate-200">{{ $loop->iteration }}</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $a->label() }}</p>
                            @if ($a->is_manual_override)
                                <span class="mt-0.5 inline-block rounded-full bg-brand-100 px-2 py-0.5 text-[11px] font-semibold text-brand-700">Manual</span>
                            @else
                                <span class="text-[11px] text-slate-400">Otomatis</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('allocations.update', $a) }}" class="flex items-center gap-2" data-ajax data-row="{{ $a->year }}-{{ $a->month }}" x-data="rupiahInput(@js($a->allocated_amount))">
                            @csrf @method('PATCH')
                            <input type="text" inputmode="numeric" autocomplete="off" :value="display" @input="onInput($event)"
                                   class="w-40 text-right font-semibold" aria-label="Alokasi {{ $a->label() }}" required>
                            <input type="hidden" name="allocated_amount" :value="raw">
                            <button class="bg-brand-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Simpan</button>
                        </form>
                        @if ($a->is_manual_override)
                            <form method="POST" action="{{ route('allocations.reset', $a) }}" data-ajax data-row="{{ $a->year }}-{{ $a->month }}">@csrf @method('DELETE')
                                <button class="btn-ghost btn-sm" title="Kembalikan ke otomatis">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                                    Reset
                                </button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@else
    <p class="rounded-2xl bg-white p-4 text-sm text-slate-500 ring-1 ring-slate-100">Envelope bulanan hanya dibuat untuk pos Biaya Hidup.</p>
@endif
@endsection
