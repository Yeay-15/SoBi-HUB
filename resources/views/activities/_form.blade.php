@php $a = $activity; @endphp
<form method="POST" action="{{ $a ? route('activities.update', $a) : route('activities.store') }}"
    enctype="multipart/form-data" class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf @if ($a)
    <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>
        @method('PUT')
    @endif
    <label class="block text-sm font-medium"><span class="req">Kategori laporan</span>
        <select name="type" class="mt-1 w-full rounded-lg border-slate-300" required>
            @foreach ($types as $t)
                <option value="{{ $t->value }}" @selected(old('type', $a?->type?->value) === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </label>
    <label class="block text-sm font-medium"><span class="req">Judul kegiatan</span>
        <input type="text" name="title" value="{{ old('title', $a?->title) }}" maxlength="200"
            class="mt-1 w-full rounded-lg border-slate-300" required>
    </label>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium">Penyelenggara
            <input type="text" name="organizer" value="{{ old('organizer', $a?->organizer) }}"
                class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium">Peran
            <select name="role" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">-</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" @selected(old('role', $a?->role?->value) === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium"><span class="req">Tanggal mulai</span>
            <input type="date" name="start_date"
                value="{{ old('start_date', $a?->start_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                class="mt-1 w-full rounded-lg border-slate-300" required>
        </label>
        <label class="block text-sm font-medium">Tanggal selesai
            <input type="date" name="end_date" value="{{ old('end_date', $a?->end_date?->format('Y-m-d')) }}"
                class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium">Lokasi
            <input type="text" name="location" value="{{ old('location', $a?->location) }}"
                class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium"><span class="req">Status progres</span>
            <select name="progress_status" class="mt-1 w-full rounded-lg border-slate-300" required>
                @foreach ($progress as $p)
                    <option value="{{ $p->value }}" @selected(old('progress_status', $a?->progress_status?->value ?? 'rencana') === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <label class="block text-sm font-medium">Ringkasan hasil / dampak
        <textarea name="summary" rows="4" class="mt-1 w-full rounded-lg border-slate-300">{{ old('summary', $a?->summary) }}</textarea>
    </label>

    <fieldset x-data="{ rows: [0], next: 1 }" class="space-y-3">
        <legend class="text-sm font-semibold">Dokumentasi <span class="font-normal text-slate-500">(foto / sertifikat / screenshot · PDF, JPG, PNG, WebP · maks 5 MB/file)</span></legend>
        <template x-for="r in rows" :key="r">
            <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-3" x-data="fileUpload(false)">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500" x-text="'File ' + (rows.indexOf(r) + 1)"></span>
                    <button type="button" class="text-slate-400 hover:text-rose-600" x-show="rows.length > 1"
                            @click="rows = rows.filter(x => x !== r)" aria-label="Hapus baris">✕</button>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-dashed bg-white px-3 py-2 transition"
                     :class="dragging ? 'border-brand-500 bg-brand-50' : 'border-slate-300'"
                     @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                     @drop.prevent="dragging = false; add($event.dataTransfer.files)">
                    <input type="file" :name="`files[${r}]`" accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" x-ref="input" @change="sync()">
                    <div class="flex min-w-0 items-center gap-2 text-sm text-slate-600">
                        <svg class="h-5 w-5 shrink-0 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                        <span class="truncate" :class="files.length && files[0].size > maxBytes ? 'text-rose-600' : ''"
                              x-text="files.length ? files[0].name + ' · ' + size(files[0]) + (files[0].size > maxBytes ? ' · terlalu besar' : '') : 'Seret file ke sini'"></span>
                    </div>
                    <button type="button" @click="$refs.input.click()" class="bg-brand-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Pilih File</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-[10rem_1fr]">
                    <select :name="`slots[${r}]`" class="w-full text-sm">
                        <option value="photo">Foto</option>
                        <option value="certificate">Sertifikat</option>
                    </select>
                    <input type="text" :name="`captions[${r}]`" placeholder="Caption laporan" maxlength="255" class="w-full text-sm">
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-slate-700 ring-1 ring-slate-200">
                    <input type="checkbox" :name="`sobi[${r}]`" value="1" class="accent-brand-600"> Atribut Sobat Bumi
                </label>
            </div>
        </template>
        <button type="button" class="btn-ghost btn-sm" @click="rows.push(next++)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah file
        </button>
        <p class="text-xs text-slate-500">Centang "Atribut Sobat Bumi" bila foto memperlihatkan PDH / rompi / lanyard / virtual background.</p>
    </fieldset>

    <div class="flex justify-end gap-2">
        <a href="{{ route('activities.index') }}"
            class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Batal</a>
        <button
            class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
    </div>
</form>
