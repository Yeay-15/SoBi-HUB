@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
@use('App\Enums\AcademicStatus')
@php $p = $profile; @endphp
<h1 class="mb-4 text-xl font-bold">Profil & Pengaturan</h1>
<form method="POST" action="{{ route('settings.update') }}" class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf @method('PUT')
    <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>
    <h2 class="font-semibold">Identitas (muncul di header laporan)</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ([['name','Nama lengkap','text',true],['nim','NIM','text',false],['program_study','Program studi','text',true],['faculty','Fakultas','text',false],['university','Perguruan tinggi','text',true],['cohort_year','Tahun angkatan beasiswa','number',true],['batch_name','Nama angkatan (mis. PFS 13)','text',false]] as [$f, $label, $type, $req])
            <label class="block text-sm font-medium"><span @class(['req' => $req])>{{ $label }}</span>
                <input type="{{ $type }}" name="{{ $f }}" value="{{ old($f, $p->$f) }}" placeholder="{{ $f === 'batch_name' ? 'PFS 13' : '' }}" class="mt-1 w-full rounded-lg border-slate-300" @required($req)>
            </label>
        @endforeach
        <label class="block text-sm font-medium"><span class="req">Status kuliah</span>
            <select name="academic_status" class="mt-1 w-full rounded-lg border-slate-300">
                @foreach (AcademicStatus::cases() as $s) <option value="{{ $s->value }}" @selected(old('academic_status', $p->academic_status) === $s->value)>{{ $s->label() }}</option> @endforeach
            </select>
        </label>
    </div>
    <h2 class="pt-2 font-semibold">Kepatuhan & keuangan</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium"><span class="req">Batas minimal IPK</span>
            <input type="number" step="0.01" min="0" max="4" name="gpa_threshold" value="{{ old('gpa_threshold', $p->gpa_threshold) }}" class="mt-1 w-full rounded-lg border-slate-300" required>
        </label>
        <label class="block text-sm font-medium"><span class="req">Tanggal jatuh tempo laporan bulanan</span>
            <input type="number" min="1" max="28" name="report_due_day" value="{{ old('report_due_day', $p->report_due_day) }}" class="mt-1 w-full rounded-lg border-slate-300" required>
        </label>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="carry_over_enabled" value="1" @checked(old('carry_over_enabled', $p->carry_over_enabled))>
        Carry-over sisa/kelebihan plafon bulan sebelumnya ke bulan berjalan
    </label>
    <div class="flex justify-end"><button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button></div>
</form>

<section class="mt-6 space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    <h2 class="font-semibold">Data & keamanan</h2>
    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <div>
            <p class="font-medium">Log Aktivitas</p>
            <p class="text-slate-500">Riwayat data yang dibuat, diubah, atau dihapus.</p>
        </div>
        <a href="{{ route('audit.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Buka log</a>
    </div>
    <hr>
    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <div>
            <p class="font-medium">Backup penuh</p>
            <p class="text-slate-500">ZIP berisi semua data (JSON) + seluruh lampiran privat. Tanpa akun/kata sandi. Simpan di tempat aman.</p>
        </div>
        <form method="POST" action="{{ route('backup.download') }}">@csrf
            <button class="rounded-lg bg-slate-800 px-4 py-2 font-semibold text-white hover:bg-slate-900">Unduh backup</button>
        </form>
    </div>
    <hr>
    <form method="POST" action="{{ route('restore.preview') }}" enctype="multipart/form-data" class="space-y-2 text-sm">
        @csrf
        <div>
            <p class="font-medium">Pulihkan dari backup</p>
            <p class="text-slate-500">Unggah ZIP hasil "Unduh backup". Anda akan melihat pratinjau dan harus mengonfirmasi sebelum data diganti.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="file" name="backup" accept=".zip,application/zip" required class="text-sm">
            <button class="rounded-lg px-4 py-2 font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Periksa backup</button>
        </div>
    </form>
</section>
@endsection
