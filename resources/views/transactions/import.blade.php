@extends('layouts.app')
@section('title', 'Impor CSV Pengeluaran')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Impor CSV Pengeluaran</h1>
    <a href="{{ route('transactions.index') }}" class="text-sm text-slate-500 hover:underline">← Kembali</a>
</div>

<form method="POST" action="{{ route('transactions.import.preview') }}" enctype="multipart/form-data"
      class="mb-4 space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf
    <label class="block text-sm font-medium">File CSV (maks. {{ $maxKb }} KB, {{ $maxRows }} baris)
        <input type="file" name="csv" accept=".csv,.txt,text/csv" required class="mt-1 block w-full text-sm">
    </label>
    <p class="text-xs text-slate-500">Anda akan melihat pratinjau lebih dulu; belum ada data yang disimpan pada langkah ini.</p>
    <div class="flex flex-wrap gap-2">
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Pratinjau</button>
        <a href="{{ route('transactions.import.template') }}" class="rounded-lg px-4 py-2 text-sm text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Unduh template</a>
    </div>
</form>

<div class="space-y-3 rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-slate-100">
    <h2 class="font-semibold">Format kolom</h2>
    <p class="text-slate-600">Baris pertama adalah header. Pemisah <code>;</code>, <code>,</code>, atau tab dikenali otomatis (Excel Indonesia biasanya memakai <code>;</code>).</p>
    <ul class="list-inside list-disc space-y-1 text-slate-700">
        <li><strong>tanggal</strong> (wajib): <code>2026-12-05</code> atau <code>05/12/2026</code></li>
        <li><strong>nominal</strong> (wajib): <code>25000</code>, <code>25.000</code>, atau <code>Rp 25.000,50</code></li>
        <li><strong>kategori</strong> (wajib): salah satu nama di bawah</li>
        <li><strong>deskripsi</strong> (wajib): maks. 255 karakter</li>
        <li><strong>pos</strong> (opsional): <code>living</code> atau <code>ukt</code>; kosong = ikut kategori</li>
        <li><strong>metode</strong> (opsional): <code>qris</code>, <code>transfer</code>, <code>ewallet</code>, <code>cash</code>; kosong = cash</li>
        <li><strong>merchant</strong> (opsional)</li>
        <li><strong>status_bukti</strong> (opsional): kosong/<code>pending</code> atau <code>self_declared</code>. Lampiran struk tidak bisa diimpor; unggah manual setelahnya.</li>
    </ul>
    <h2 class="pt-2 font-semibold">Kategori yang dikenali</h2>
    <div class="flex flex-wrap gap-1.5">
        @foreach ($categories as $c)
            <span class="rounded-full px-2 py-0.5 text-xs {{ $c->pocket->badgeClass() }}">{{ $c->name }}</span>
        @endforeach
    </div>
    <p class="text-xs text-slate-500">Baris yang tampak duplikat (tanggal &amp; nominal sama dengan data yang sudah ada atau baris lain di file) ditandai dan dilewati secara default.</p>
</div>
@endsection
