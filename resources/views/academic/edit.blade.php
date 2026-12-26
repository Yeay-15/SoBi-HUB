@extends('layouts.app')
@section('title', 'Ubah Data Akademik')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Semester {{ $record->periodLabel() }} · S{{ $record->semester_no }}</h1>
    <form method="POST" action="{{ route('academic.destroy', $record) }}" onsubmit="return confirm('Hapus data semester ini beserta dokumennya?')">
        @csrf @method('DELETE')
        <button class="rounded-lg border border-rose-300 px-3 py-1.5 text-sm text-rose-700 hover:bg-rose-50">Hapus</button>
    </form>
</div>
@include('academic._form')
@if ($record->attachments->isNotEmpty())
<section class="mt-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    <h2 class="mb-2 font-semibold">Dokumen tersimpan</h2>
    @include('partials.attachments', ['attachments' => $record->attachments, 'deletable' => true])
</section>
@endif
@endsection
