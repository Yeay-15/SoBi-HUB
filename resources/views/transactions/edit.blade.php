@extends('layouts.app')
@section('title', 'Ubah Pengeluaran')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Ubah Pengeluaran</h1>
    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Hapus pengeluaran ini beserta lampirannya?')">
        @csrf @method('DELETE')
        <button class="btn-danger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/><path d="M10 11v5M14 11v5"/></svg> Hapus</button>
    </form>
</div>
@include('transactions._form')
@if ($transaction->attachments->isNotEmpty())
<section class="mt-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    <h2 class="mb-2 font-semibold">Lampiran saat ini</h2>
    @include('partials.attachments', ['attachments' => $transaction->attachments, 'deletable' => true])
</section>
@endif
@endsection
