@extends('layouts.app')
@section('title', 'Ubah Dana Masuk')
@section('content')
<h1 class="mb-1 text-xl font-bold">Ubah Dana Masuk</h1>
<p class="mb-4 text-sm text-amber-700">Mengubah nominal / cakupan / tanggal terima akan menghitung ulang envelope otomatis. Bulan yang Anda ubah manual dipertahankan.</p>
@include('funding._form')
@if ($disbursement->attachments->isNotEmpty())
<section class="mt-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    <h2 class="mb-2 font-semibold">Lampiran saat ini</h2>
    @include('partials.attachments', ['attachments' => $disbursement->attachments, 'deletable' => true])
</section>
@endif
@endsection
