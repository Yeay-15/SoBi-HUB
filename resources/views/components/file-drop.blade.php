@props([
    'name',
    'label' => null,
    'hint' => 'PDF, JPG, PNG, WebP · maks 5 MB per file',
    'multiple' => true,
    'compact' => false,
])
{{-- Zona unggah modern: seret-lepas, tombol biru, daftar file dengan tombol hapus. Logika: Alpine.data('fileUpload') di app.js --}}
<div x-data="fileUpload({{ $multiple ? 'true' : 'false' }})" {{ $attributes->class(['w-full']) }}>
    @if ($label)
        <span class="block text-sm font-medium">{{ $label }}</span>
    @endif

    <div class="{{ $compact ? 'mt-1 flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-dashed px-3 py-2' : 'mt-1 rounded-xl border-2 border-dashed px-4 py-6 text-center' }} transition"
         :class="dragging ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-slate-50'"
         @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
         @drop.prevent="dragging = false; add($event.dataTransfer.files)">
        <input type="file" name="{{ $name }}" @if ($multiple) multiple @endif accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" x-ref="input" @change="sync()">

        @if ($compact)
            <div class="flex min-w-0 items-center gap-2 text-sm text-slate-600">
                <svg class="h-5 w-5 shrink-0 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                <span class="truncate" x-text="files.length ? (files.length === 1 ? files[0].name : files.length + ' file dipilih') : 'Seret file ke sini'"></span>
            </div>
            <button type="button" @click="$refs.input.click()" class="bg-brand-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Pilih File</button>
        @else
            <svg class="mx-auto h-8 w-8 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
            <p class="mt-2 text-sm text-slate-600">Seret file ke sini, atau</p>
            <button type="button" @click="$refs.input.click()" class="mt-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Pilih File</button>
            <p class="mt-2 text-xs text-slate-500">{{ $hint }}</p>
        @endif
    </div>

    <ul class="mt-2 space-y-1" x-show="files.length" x-cloak>
        <template x-for="(f, i) in files" :key="f.name + f.size + i">
            <li class="flex items-center justify-between rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-200">
                <span class="min-w-0 truncate" x-text="f.name"></span>
                <span class="ml-3 flex shrink-0 items-center gap-3">
                    <span class="text-xs" :class="f.size > maxBytes ? 'font-semibold text-rose-600' : 'text-slate-500'"
                          x-text="size(f) + (f.size > maxBytes ? ' · terlalu besar' : '')"></span>
                    <button type="button" @click="remove(i)" class="text-slate-400 hover:text-rose-600" aria-label="Hapus file">✕</button>
                </span>
            </li>
        </template>
    </ul>
    @if ($compact)
        <p class="mt-1 text-[11px] text-slate-400">{{ $hint }}</p>
    @endif
</div>
