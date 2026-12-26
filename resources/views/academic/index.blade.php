@extends('layouts.app')
@section('title', 'Akademik')
@section('content')
    @use('App\Enums\DocSlot')
    @php
        $threshold = $profile->gpa_threshold;
        $latestStatus = $latest?->gpaStatus($threshold);
    @endphp
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-bold">Perkembangan Akademik</h1>
        <a href="{{ route('academic.create') }}"
            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Tambah
            Semester</a>
    </div>

    <div class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">IPK terakhir</p>
        @if ($latest)
            <p class="mt-1 flex items-center gap-2 text-2xl font-bold">{{ number_format((float) $latest->ipk, 2, ',', '.') }}
                <span
                    class="rounded-full px-2 py-0.5 text-xs font-medium {{ $latestStatus->badgeClass() }}">{{ $latestStatus->label() }}</span>
            </p>
            <p class="text-xs text-slate-500">Batas minimal {{ number_format((float) $threshold, 2, ',', '.') }} · Semester
                {{ $latest->periodLabel() }}</p>
        @else
            <p class="mt-1 text-sm text-slate-500">Belum ada IPK tercatat.</p>
        @endif
    </div>

    @forelse ($records as $r)
        @php $st = $r->gpaStatus($threshold); @endphp
        <a href="{{ route('academic.edit', $r) }}"
            class="mb-2 block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">Semester {{ $r->periodLabel() }} <span class="font-normal text-slate-500">·
                            S{{ $r->semester_no }}</span></p>
                    <p class="text-sm text-slate-600">{{ $r->status->label() }} · {{ $r->sks ?? '–' }} SKS · IPS
                        {{ $r->ips ?? '–' }} · IPK {{ $r->ipk ?? '–' }}</p>
                    <p class="text-xs text-slate-500">Mulai {{ $r->periodDate()->locale('id')->translatedFormat('j F Y') }}@unless ($r->start_date) (bawaan) @endunless
                        @if ($r->end_date) · Selesai {{ $r->end_date->locale('id')->translatedFormat('j F Y') }} @endif</p>
                    @if ($r->is_transition_month)
                        <p class="text-xs text-sky-700">Bulan pergantian semester</p>
                    @endif
                </div>
                @if ($st)
                    <span
                        class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $st->badgeClass() }}">{{ $st->label() }}</span>
                @endif
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                @foreach (DocSlot::academicSlots() as $slot)
                    @php $n = $r->attachments->where('doc_slot', $slot)->count(); @endphp
                    <span
                        class="rounded px-1.5 py-0.5 {{ $n ? 'bg-emerald-50 text-brand-700' : 'bg-slate-100 text-slate-400' }}">{{ $slot->label() }}
                        {{ $n ? "($n)" : '-' }}</span>
                @endforeach
            </div>
        </a>
    @empty
        <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Belum ada data semester.</p>
    @endforelse
@endsection
