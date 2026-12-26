@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
@php $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']; @endphp
<h1 class="mb-4 text-xl font-bold">Laporan</h1>

<form method="POST" action="{{ route('reports.store') }}" class="mb-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100"
      x-data="{ type: '{{ old('report_type', 'monthly') }}' }">
    @csrf
    <h2 class="mb-3 font-semibold">Buat / buka laporan</h2>
    <div class="grid gap-3 sm:grid-cols-4">
        <label class="block text-sm font-medium">Tipe
            <select name="report_type" x-model="type" class="mt-1 w-full rounded-lg border-slate-300">
                @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->label() }}</option> @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium"><span x-text="type === 'semester' ? 'Tahun mulai TA' : 'Tahun'"></span>
            <input type="number" name="year" min="2020" max="2100" value="{{ old('year', now()->year) }}" class="mt-1 w-full rounded-lg border-slate-300" required>
        </label>
        <label class="block text-sm font-medium" x-show="type === 'monthly'">Bulan
            <select name="month" class="mt-1 w-full rounded-lg border-slate-300" :disabled="type !== 'monthly'">
                @foreach ($months as $i => $m) <option value="{{ $i + 1 }}" @selected(old('month', now()->month) == $i + 1)>{{ $m }}</option> @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium" x-show="type === 'semester'" x-cloak>Semester
            <select name="semester_no" class="mt-1 w-full rounded-lg border-slate-300" :disabled="type !== 'semester'">
                <option value="1">Ganjil (Sep–Jan)</option>
                <option value="2">Genap (Feb–Agu)</option>
            </select>
        </label>
        <div class="flex items-end"><button class="w-full rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Buka</button></div>
    </div>
</form>

@forelse ($reports as $r)
    <a href="{{ route('reports.show', $r) }}" class="mb-2 flex items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
        <div>
            <p class="font-semibold">{{ $r->title() }}</p>
            @if ($r->submitted_at) <p class="text-xs text-slate-500">Dilaporkan {{ $r->submitted_at->format('d/m/Y H:i') }}</p> @endif
        </div>
        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $r->status->badgeClass() }}">{{ $r->status->label() }}</span>
    </a>
@empty
    <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Belum ada laporan. Pilih periode di atas untuk memulai.</p>
@endforelse
@endsection
