@extends('layouts.app')
@section('title', 'Pengeluaran')
@section('content')
@use('App\Support\Money')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Pengeluaran</h1>
    <div class="flex items-center gap-2">
        <a href="{{ route('transactions.import') }}" class="rounded-lg px-3 py-2 text-sm text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Impor CSV</a>
        <a href="{{ route('transactions.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Catat Pengeluaran</a>
    </div>
</div>

<form method="GET" class="mb-4 grid grid-cols-2 items-center gap-2.5 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-100 sm:grid-cols-4 lg:grid-cols-5">
    <select name="month" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua bulan</option>
        @foreach (range(1, 12) as $mo)
            <option value="{{ $mo }}" @selected(($filters['month'] ?? null) == $mo)>{{ \Illuminate\Support\Carbon::create(2000, $mo, 1)->locale('id')->translatedFormat('F') }}</option>
        @endforeach
    </select>
    <input type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="Tahun" class="rounded-lg border-slate-300 text-sm">
    <select name="pocket" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua pos</option>
        <option value="living" @selected(($filters['pocket'] ?? '') === 'living')>Biaya Hidup</option>
        <option value="ukt" @selected(($filters['pocket'] ?? '') === 'ukt')>UKT / SPP</option>
    </select>
    <select name="category_id" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c) <option value="{{ $c->id }}" @selected(($filters['category_id'] ?? null) == $c->id)>{{ $c->name }}</option> @endforeach
    </select>
    <select name="receipt_status" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua status bukti</option>
        @foreach (\App\Enums\ReceiptStatus::cases() as $st) <option value="{{ $st->value }}" @selected(($filters['receipt_status'] ?? '') === $st->value)>{{ $st->label() }}</option> @endforeach
    </select>
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari deskripsi / merchant" class="col-span-2 rounded-lg border-slate-300 text-sm sm:col-span-4 lg:col-span-5">
    <div class="col-span-2 flex gap-2 sm:col-span-4 lg:col-span-5">
        <button class="rounded-xl bg-slate-800 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-900">Terapkan</button>
        <a href="{{ route('transactions.index') }}" class="rounded-lg px-3 py-1.5 text-sm text-slate-500 hover:bg-slate-100">Reset</a>
        <p class="ml-auto self-center text-sm text-slate-600">Total hasil filter: <strong>{{ Money::rupiah($total) }}</strong></p>
    </div>
</form>

@forelse ($transactions as $tx)
    <div class="mb-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ $tx->description }}</p>
                <p class="text-xs text-slate-500">{{ $tx->tx_date->format('d/m/Y') }} · {{ $tx->category->name }}@if ($tx->merchant) · {{ $tx->merchant }}@endif · {{ $tx->payment_method->label() }}</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $tx->pocket->badgeClass() }}">{{ $tx->pocket->label() }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $tx->receipt_status->badgeClass() }}">{{ $tx->receipt_status->label() }}@if ($tx->attachments_count) ({{ $tx->attachments_count }})@endif</span>
                    @if ($tx->items->isNotEmpty())
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $tx->items->count() }} item</span>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <p class="font-bold">{{ Money::rupiah($tx->amount) }}</p>
                <a href="{{ route('transactions.edit', $tx) }}" class="btn-outline btn-sm"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg> Ubah</a>
            </div>
        </div>
        @if ($tx->items->isNotEmpty())
            <details class="mt-2 border-t border-slate-100 pt-2 text-sm">
                <summary class="cursor-pointer text-xs font-medium text-slate-600">Lihat rincian belanja</summary>
                <table class="mt-2 w-full text-left text-xs text-slate-700">
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tx->items as $item)
                            <tr>
                                <td class="py-1.5 pr-2">{{ $item->name }}<span class="block text-slate-400">{{ $item->category?->name ?? $tx->category->name }}</span></td>
                                <td class="whitespace-nowrap py-1.5 pr-2 text-right text-slate-500">{{ Money::qtyUnit($item->quantity, $item->unit) }} × {{ Money::rupiah($item->unit_price) }}</td>
                                <td class="whitespace-nowrap py-1.5 text-right font-semibold">{{ Money::rupiah($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </div>
@empty
    <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Tidak ada pengeluaran yang cocok.</p>
@endforelse

<div class="mt-4">{{ $transactions->links() }}</div>
@endsection
