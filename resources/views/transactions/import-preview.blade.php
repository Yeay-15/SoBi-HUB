@extends('layouts.app')
@section('title', 'Pratinjau Impor')
@section('content')
@use('App\Support\Money')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Pratinjau Impor</h1>
    <a href="{{ route('transactions.import') }}" class="text-sm text-slate-500 hover:underline">← Unggah ulang</a>
</div>

<div class="mb-4 rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-slate-100">
    <p class="mb-2 text-slate-600">File: <strong>{{ $filename }}</strong></p>
    <div class="flex flex-wrap gap-2">
        <span class="rounded-full bg-slate-100 px-3 py-1">{{ $summary['total'] }} baris</span>
        <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">{{ $summary['valid'] }} valid</span>
        <span class="rounded-full bg-rose-100 px-3 py-1 text-rose-800">{{ $summary['invalid'] }} galat</span>
        <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-800">{{ $summary['duplicate'] }} mirip duplikat</span>
    </div>
</div>

@if ($summary['valid'] > 0)
<form method="POST" action="{{ route('transactions.import.store') }}" class="mb-4 space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @if ($summary['duplicate'] > 0)
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="include_duplicates" value="1" class="mt-0.5 rounded border-slate-300">
            <span>Tetap impor {{ $summary['duplicate'] }} baris yang tampak duplikat (default: dilewati)</span>
        </label>
    @endif
    @if ($summary['invalid'] > 0)
        <p class="text-sm text-rose-700">{{ $summary['invalid'] }} baris galat tidak akan diimpor. Perbaiki di file lalu unggah ulang bila perlu.</p>
    @endif
    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Impor baris valid</button>
</form>
@else
<p class="mb-4 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800">Tidak ada baris valid untuk diimpor. Perbaiki galat di bawah, lalu unggah ulang.</p>
@endif

@foreach ($rows as $row)
    @php $ok = $row['data'] !== null; @endphp
    <div class="mb-2 rounded-2xl bg-white p-3 text-sm shadow-sm ring-1 {{ ! $ok ? 'ring-rose-200' : ($row['duplicate'] ? 'ring-amber-200' : 'ring-slate-100') }}">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ $row['raw']['deskripsi'] !== '' ? $row['raw']['deskripsi'] : '(tanpa deskripsi)' }}</p>
                <p class="text-xs text-slate-500">
                    Baris {{ $row['line'] }} · {{ $ok ? \Illuminate\Support\Carbon::parse($row['data']['tx_date'])->format('d/m/Y') : $row['raw']['tanggal'] }}
                    · {{ $row['category'] ?? $row['raw']['kategori'] }}
                    @if ($ok) · {{ \App\Enums\PaymentMethod::from($row['data']['payment_method'])->label() }} @endif
                </p>
            </div>
            <p class="shrink-0 font-bold">{{ $ok ? Money::rupiah($row['data']['amount']) : $row['raw']['nominal'] }}</p>
        </div>
        @foreach ($row['errors'] as $error)
            <p class="mt-1 text-xs text-rose-700"><x-icon name="x-circle" class="inline h-3.5 w-3.5 align-[-3px]"/> {{ $error }}</p>
        @endforeach
        @if ($row['duplicate'])
            <p class="mt-1 text-xs text-amber-700"><x-icon name="alert" class="inline h-3.5 w-3.5 align-[-3px]"/> {{ $row['duplicate'] }}</p>
        @endif
    </div>
@endforeach
@endsection
