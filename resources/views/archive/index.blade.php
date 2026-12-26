@extends('layouts.app')
@section('title', 'Arsip Dokumen')
@section('content')
@use('App\Enums\ArchiveFolder')
@php
    $mn = fn ($m) => \Illuminate\Support\Carbon::create(2000, $m, 1)->locale('id')->translatedFormat('F');
    $q = fn (array $p) => route('archive.index', array_filter($p + ['view' => $view === 'grid' ? 'grid' : null]));
@endphp

<div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-xl font-bold">Arsip Dokumen</h1>
    <p class="text-xs text-slate-500">{{ $totalFiles }} file · {{ number_format($totalBytes / 1048576, 1, ',', '.') }} MB</p>
</div>

<form method="GET" action="{{ route('archive.index') }}" class="mb-3 flex gap-2" role="search">
    @if ($view === 'grid') <input type="hidden" name="view" value="grid"> @endif
    <input type="search" name="q" value="{{ $term }}" minlength="2" maxlength="100" placeholder="Cari nama file, keterangan, atau sumber…" aria-label="Cari dokumen"
           class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Cari</button>
    @if ($term !== '') <a href="{{ $q([]) }}" class="rounded-lg px-3 py-2 text-sm ring-1 ring-slate-200">Reset</a> @endif
</form>
@error('q') <p class="mb-3 text-sm text-rose-700">{{ $message }}</p> @enderror

<nav class="mb-4 flex flex-wrap items-center gap-1 text-sm text-slate-600" aria-label="Breadcrumb">
    <a href="{{ $q([]) }}" class="hover:underline"><x-icon name="folder" class="inline h-4 w-4 text-brand-600 align-[-3px]"/> Arsip</a>
    @if ($year) › <a href="{{ $q(['year' => $year]) }}" class="hover:underline">{{ $year }}</a> @endif
    @if ($month) › <a href="{{ $q(['year' => $year, 'month' => $month]) }}" class="hover:underline">{{ $mn($month) }}</a> @endif
    @if ($folder) › <span class="font-medium">{{ $folder->label() }}</span> @endif
    @if ($level === 'search') › <span class="font-medium">Hasil pencarian “{{ $term }}”</span> @endif
    @if (in_array($level, ['files', 'search']))
        <span class="ml-auto flex gap-1">
            @foreach (['list' => 'Daftar', 'grid' => 'Thumbnail'] as $mode => $label)
                <a href="{{ route('archive.index', array_filter(['q' => $term ?: null, 'year' => $year, 'month' => $month, 'folder' => $folder?->value, 'view' => $mode === 'grid' ? 'grid' : null])) }}"
                   class="rounded-lg px-2.5 py-1 text-xs {{ $view === $mode ? 'bg-emerald-100 font-semibold text-emerald-800' : 'bg-white ring-1 ring-slate-200' }}">{{ $label }}</a>
            @endforeach
        </span>
    @endif
</nav>

@if ($level === 'search' && $files->isEmpty())
    <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Tidak ada dokumen yang cocok dengan “{{ $term }}”.</p>
@elseif ($level === 'years')
    <div class="grid gap-2 sm:grid-cols-3">
        @forelse ($years as $y => $n)
            <a href="{{ $q(['year' => $y]) }}" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
                <p class="text-lg font-bold"><x-icon name="folder" class="inline h-5 w-5 text-brand-600 align-[-3px]"/> {{ $y }}</p><p class="text-xs text-slate-500">{{ $n }} file</p>
            </a>
        @empty
            <p class="col-span-full rounded-2xl bg-white p-8 text-center text-slate-500">Belum ada dokumen. Unggah struk, KRS/KHS, atau dokumentasi kegiatan dan semuanya akan muncul di sini.</p>
        @endforelse
    </div>
@elseif ($level === 'months')
    <div class="grid gap-2 sm:grid-cols-3">
        @forelse ($months as $m => $n)
            <a href="{{ $q(['year' => $year, 'month' => $m]) }}" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300">
                <p class="font-bold"><x-icon name="folder" class="inline h-5 w-5 text-brand-600 align-[-3px]"/> {{ $mn($m) }}</p><p class="text-xs text-slate-500">{{ $n }} file</p>
            </a>
        @empty
            <p class="col-span-full text-sm text-slate-500">Tidak ada dokumen pada tahun ini.</p>
        @endforelse
    </div>
@elseif ($level === 'folders')
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        @foreach (ArchiveFolder::cases() as $fo)
            <a href="{{ $q(['year' => $year, 'month' => $month, 'folder' => $fo->value]) }}" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 hover:ring-brand-300 {{ $folders[$fo->value] ? '' : 'opacity-60' }}">
                <p class="font-bold"><x-icon :name="$fo->icon()" class="inline h-5 w-5 text-brand-600 align-[-4px]"/> {{ $fo->label() }}</p><p class="text-xs text-slate-500">{{ $folders[$fo->value] }} file</p>
            </a>
        @endforeach
    </div>
@else
    @if ($files->isEmpty())
        <p class="rounded-2xl bg-white p-8 text-center text-slate-500">Folder ini kosong.</p>
    @else
        <p class="mb-2 text-xs text-slate-500">Menampilkan {{ $files->firstItem() }}-{{ $files->lastItem() }} dari {{ $files->total() }} file</p>
    @endif
    @unless ($files->isEmpty())
    @if ($view === 'grid')
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($files as $it)
                @php $a = $it['attachment']; @endphp
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <button type="button" class="block aspect-square w-full bg-slate-100"
                            @click="$dispatch('open-preview', { url: '{{ route('attachments.show', $a) }}', mime: '{{ $a->mime_type }}', name: @js($a->original_name) })">
                        @if ($a->isImage()) <img src="{{ route('attachments.thumb', $a) }}" alt="{{ $a->original_name }}" loading="lazy" class="h-full w-full object-cover">
                        @else <x-icon name="file" class="h-10 w-10 text-slate-300"/> @endif
                    </button>
                    <div class="p-2 text-xs"><p class="truncate font-medium">{{ $a->original_name }}</p>
                        <p class="truncate text-slate-500">{{ $a->doc_slot->label() }} · {{ $it['source'] }}</p></div>
                </div>
            @endforeach
        </div>
    @else
        <ul class="divide-y rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
            @foreach ($files as $it)
                @php $a = $it['attachment']; @endphp
                <li class="flex items-center justify-between gap-3 p-3 text-sm">
                    <button type="button" class="flex min-w-0 items-center gap-2 text-left hover:underline"
                            @click="$dispatch('open-preview', { url: '{{ route('attachments.show', $a) }}', mime: '{{ $a->mime_type }}', name: @js($a->original_name) })">
                        <x-icon :name="$a->isPdf() ? 'file' : 'image'" class="h-4 w-4 shrink-0 text-slate-500"/><span class="truncate">{{ $a->original_name }}</span>
                    </button>
                    <span class="hidden shrink-0 text-xs text-slate-500 sm:block">@if ($level === 'search') {{ $it['year'] }} › {{ $mn($it['month']) }} › {{ $it['folder']->label() }} · @endif{{ $a->doc_slot->label() }} · {{ $a->humanSize() }}</span>
                    <a href="{{ $it['url'] }}" class="shrink-0 truncate text-xs text-brand-700 underline" title="Buka data sumber">{{ \Illuminate\Support\Str::limit($it['source'], 28) }}</a>
                </li>
            @endforeach
        </ul>
    @endif
    @endunless
    @if ($files->hasPages())
        <div class="mt-4">{{ $files->links() }}</div>
    @endif
@endif
@endsection
