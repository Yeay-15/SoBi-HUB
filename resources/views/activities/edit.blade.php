@extends('layouts.app')
@section('title', 'Ubah Kegiatan')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Ubah Kegiatan</h1>
    <form method="POST" action="{{ route('activities.destroy', $activity) }}" onsubmit="return confirm('Hapus kegiatan ini beserta dokumentasinya?')">
        @csrf @method('DELETE')
        <button class="rounded-lg border border-rose-300 px-3 py-1.5 text-sm text-rose-700 hover:bg-rose-50">Hapus</button>
    </form>
</div>
@include('activities._form')
@if ($activity->attachments->isNotEmpty())
<section class="mt-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    <h2 class="mb-2 font-semibold">Dokumentasi tersimpan</h2>
    @include('partials.attachments', ['attachments' => $activity->attachments, 'deletable' => true, 'meta' => true])
</section>
@endif
@endsection
