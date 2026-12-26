@extends('layouts.app')
@section('title', 'Kegiatan')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Aktivitas & Green Initiative</h1>
    <a href="{{ route('activities.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Catat Kegiatan</a>
</div>
<form method="GET" class="mb-4 grid grid-cols-2 gap-2 sm:flex">
    <select name="type" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua kategori</option>
        @foreach (\App\Enums\ActivityType::cases() as $t) <option value="{{ $t->value }}" @selected(($filters['type'] ?? '') === $t->value)>{{ $t->label() }}</option> @endforeach
    </select>
    <select name="progress_status" class="rounded-lg border-slate-300 text-sm">
        <option value="">Semua status</option>
        @foreach (\App\Enums\ProgressStatus::cases() as $p) <option value="{{ $p->value }}" @selected(($filters['progress_status'] ?? '') === $p->value)>{{ $p->label() }}</option> @endforeach
    </select>
    <button class="rounded-lg bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Terapkan</button>
</form>

@forelse ($activities as $a)
    <a href="{{ route('activities.edit', $a) }}" class="mb-2 block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $a->type->isGreen() ? 'bg-emerald-100 text-brand-700' : 'bg-indigo-100 text-indigo-700' }}">{{ $a->type->label() }}</span>
                <p class="mt-1 truncate font-semibold">{{ $a->title }}</p>
                <p class="text-xs text-slate-500">{{ $a->start_date->format('d/m/Y') }}@if ($a->end_date) – {{ $a->end_date->format('d/m/Y') }}@endif
                    @if ($a->role) · {{ $a->role->label() }} @endif @if ($a->organizer) · {{ $a->organizer }} @endif</p>
            </div>
            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $a->progress_status->badgeClass() }}">{{ $a->progress_status->label() }}</span>
        </div>
        <p class="mt-1.5 text-xs text-slate-500"><x-icon name="clip" class="inline h-3.5 w-3.5 align-[-3px]"/> {{ $a->attachments_count }} dokumentasi @if ($a->sobi_count) · <x-icon name="leaf" class="inline h-3.5 w-3.5 align-[-3px]"/> {{ $a->sobi_count }} beratribut Sobat Bumi @endif</p>
    </a>
@empty
    <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Belum ada kegiatan yang cocok.</p>
@endforelse
@endsection
