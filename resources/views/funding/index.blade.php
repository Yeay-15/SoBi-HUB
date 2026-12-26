@extends('layouts.app')
@section('title', 'Dana Masuk')
@section('content')
@use('App\Support\Money')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Dana Masuk</h1>
    <a href="{{ route('funding.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Catat Dana Masuk</a>
</div>
@forelse ($disbursements as $d)
    <a href="{{ route('funding.show', $d) }}" class="mb-2 block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $d->pocket->badgeClass() }}">{{ $d->pocket->label() }}</span>
                <p class="mt-1 text-sm text-slate-500">{{ $d->periodLabel() }} · diterima {{ $d->received_at->format('d/m/Y') }}@if ($d->pocket === \App\Enums\Pocket::Living) · {{ $d->coverage_months }} bulan @endif</p>
            </div>
            <p class="text-lg font-bold">{{ Money::rupiah($d->amount) }}</p>
        </div>
        @if ($d->attachments_count) <p class="mt-1 text-xs text-slate-400"><x-icon name="clip" class="inline h-3.5 w-3.5 align-[-3px]"/> {{ $d->attachments_count }} lampiran</p> @endif
    </a>
@empty
    <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Belum ada dana masuk. Catat pencairan pertama Anda.</p>
@endforelse
@endsection
