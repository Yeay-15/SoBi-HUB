@extends('layouts.app')
@section('title', 'Pratinjau Pemulihan')
@section('content')
@php
    $labels = [
        'funding_disbursements' => 'Dana Masuk', 'monthly_allocations' => 'Alokasi bulanan', 'transactions' => 'Pengeluaran', 'transaction_items' => 'Rincian belanja',
        'academic_records' => 'Akademik', 'activities' => 'Kegiatan', 'attachments' => 'Lampiran', 'reports' => 'Laporan',
    ];
@endphp
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Pratinjau Pemulihan</h1>
    <a href="{{ route('settings.edit') }}" class="text-sm text-slate-500 hover:underline">← Batal</a>
</div>

<div class="mb-4 rounded-2xl bg-white p-4 text-sm shadow-sm ring-1 ring-slate-100">
    <p class="text-slate-600">File: <strong>{{ $filename }}</strong>@if ($summary['created_at']) · dibuat {{ \Illuminate\Support\Carbon::parse($summary['created_at'])->locale('id')->translatedFormat('j F Y H:i') }}@endif</p>
    <p class="mt-1 text-brand-700"><x-icon name="check-circle" class="inline h-4 w-4 align-[-3px]"/> Struktur, tipe file, dan checksum {{ $summary['files'] }} file lulus pemeriksaan.</p>
    @if ($summary['files_missing'] > 0)
        <p class="mt-1 text-amber-700"><x-icon name="alert" class="inline h-4 w-4 align-[-3px]"/> {{ $summary['files_missing'] }} lampiran tidak punya file di backup (sudah hilang saat backup dibuat). Barisnya tetap dipulihkan.</p>
    @endif

    <table class="mt-3 w-full text-left">
        <thead><tr class="text-xs text-slate-500"><th class="py-1">Data</th><th class="py-1 text-right">Saat ini</th><th class="py-1 text-right">Setelah pemulihan</th></tr></thead>
        <tbody>
        @foreach ($labels as $key => $label)
            <tr class="border-t border-slate-100">
                <td class="py-1">{{ $label }}</td>
                <td class="py-1 text-right">{{ $summary['current'][$key] ?? 0 }}</td>
                <td class="py-1 text-right font-semibold">{{ $summary['backup'][$key] ?? 0 }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<form method="POST" action="{{ route('restore.store') }}" class="space-y-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="filename" value="{{ $filename }}">
    <p class="font-semibold text-rose-800">Semua data di atas akan DIGANTI dengan isi backup ini.</p>
    <ul class="list-inside list-disc text-rose-800">
        <li>Data yang dibuat setelah backup ini hilang. Unduh backup terbaru dulu bila ragu.</li>
        <li>Akun &amp; kata sandi tidak berubah. Log aktivitas dipertahankan.</li>
        <li>Tindakan ini tidak bisa dibatalkan.</li>
    </ul>
    <label class="block font-medium">Ketik <code>{{ $confirmWord }}</code> untuk melanjutkan
        <input type="text" name="confirm" autocomplete="off" required class="mt-1 w-full rounded-lg border-rose-300">
    </label>
    <button class="rounded-lg bg-rose-600 px-4 py-2 font-semibold text-white hover:bg-rose-700">Pulihkan sekarang</button>
</form>
@endsection
