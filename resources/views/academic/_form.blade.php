@php
    $r = $record;
    $m = now()->month;
    $defaultStart = $m >= 8 ? now()->year : now()->year - 1;
    $defaultTerm = ($m >= 8 || $m === 1) ? 'ganjil' : 'genap';
@endphp
<form method="POST" action="{{ $r ? route('academic.update', $r) : route('academic.store') }}" enctype="multipart/form-data"
      x-data="{ term: @js(old('semester_term', $r?->term() ?? $defaultTerm)), year: @js((int) old('academic_year_start', $r?->startYear() ?? $defaultStart)), startDate: @js(old('start_date', $r?->start_date?->format('Y-m-d')) ?? '') }"
      class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf @if ($r) @method('PUT') @endif
    <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>
    <div class="grid items-start gap-4 sm:grid-cols-3">
        <label class="block text-sm font-medium"><span class="req">Semester</span>
            <select name="semester_term" x-model="term" class="mt-1 w-full rounded-lg border-slate-300" required>
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
            </select>
        </label>
        <label class="block text-sm font-medium"><span class="req">Tahun akademik (tahun awal)</span>
            <input type="number" name="academic_year_start" min="2000" max="2100" x-model.number="year" class="mt-1 w-full rounded-lg border-slate-300" required>
            <span class="text-xs font-normal text-slate-500" x-show="year" x-cloak>
                <strong class="text-brand-700" x-text="'Semester ' + (term === 'genap' ? 'Genap' : 'Ganjil') + ' ' + year + '/' + (year + 1)"></strong></span>
        </label>
        <label class="block text-sm font-medium"><span class="req">Status kuliah</span>
            <select name="status" class="mt-1 w-full rounded-lg border-slate-300">
                @foreach ($statuses as $s) <option value="{{ $s->value }}" @selected(old('status', $r?->status?->value ?? 'aktif') === $s->value)>{{ $s->label() }}</option> @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">SKS
            <input type="number" name="sks" min="0" max="40" value="{{ old('sks', $r?->sks) }}" class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium">IPS
            <input type="number" step="0.01" min="0" max="4" name="ips" value="{{ old('ips', $r?->ips) }}" class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium">IPK kumulatif
            <input type="number" step="0.01" min="0" max="4" name="ipk" value="{{ old('ipk', $r?->ipk) }}" class="mt-1 w-full rounded-lg border-slate-300">
        </label>
        <label class="block text-sm font-medium">Semester ke-
            <input type="number" name="semester_no" min="1" max="14" value="{{ old('semester_no', $r?->semester_no) }}" placeholder="Otomatis" class="mt-1 w-full rounded-lg border-slate-300">
            <span class="text-xs font-normal text-slate-500">Kosongkan agar dihitung otomatis.</span>
        </label>
        {{-- Tanggal mulai semester --}}
        <div class="relative block text-sm font-medium" x-data="datePicker(@js(old('start_date', $r?->start_date?->format('Y-m-d'))))"
             x-effect="const a = Number(year); if (!a) { min = ''; max = ''; } else { min = term === 'ganjil' ? a + '-06-01' : a + '-12-01'; max = term === 'ganjil' ? a + '-12-31' : (a + 1) + '-08-31'; } if (value && ((min && value < min) || (max && value > max))) value = ''; startDate = value;"
             @keydown.escape.window="open = false" @click.outside="open = false">
            <span>Tanggal mulai semester</span>
            <input type="hidden" name="start_date" :value="value">
            <button type="button" @click="toggle(term === 'ganjil' ? year + '-09-01' : (year + 1) + '-02-01')" :aria-expanded="open"
                    class="mt-1 flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3 py-2 text-left font-normal">
                <span x-text="value ? label : 'Pakai tanggal bawaan'" :class="value ? '' : 'text-slate-400'"></span>
                <svg class="h-5 w-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
            </button>
            <div x-show="open" x-transition.origin.top.left x-cloak
                 class="absolute z-30 mt-2 w-72 rounded-2xl bg-white p-3 shadow-xl ring-1 ring-slate-200">
                <div class="mb-2 flex items-center justify-between">
                    <button type="button" @click="shift(-1)" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Bulan sebelumnya">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <span class="text-sm font-semibold text-slate-900" x-text="title"></span>
                    <button type="button" @click="shift(1)" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Bulan berikutnya">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 text-center text-xs font-semibold text-slate-400">
                    <template x-for="h in hari" :key="h"><span class="py-1" x-text="h"></span></template>
                </div>
                <div class="grid grid-cols-7 gap-y-1 text-center text-sm">
                    <template x-for="c in cells" :key="c.iso">
                        <button type="button" @click="pick(c.iso)" x-text="c.day" :disabled="c.disabled"
                                class="mx-auto h-9 w-9 rounded-full font-normal transition"
                                :class="c.disabled ? 'cursor-not-allowed text-slate-300 line-through opacity-50' : (c.iso === value ? 'bg-brand-600 font-semibold text-white' : (c.other ? 'text-slate-300 hover:bg-slate-100' : 'text-slate-800 hover:bg-brand-50') + (isToday(c.iso) && c.iso !== value ? ' ring-1 ring-brand-400' : ''))"></button>
                    </template>
                </div>
                <div class="mt-2 flex justify-between border-t border-slate-100 pt-2 text-sm">
                    <button type="button" @click="value = ''; open = false" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100">Pakai bawaan</button>
                    <button type="button" @click="today()" class="rounded-lg px-2 py-1 font-semibold text-brand-600 hover:bg-brand-50">Hari ini</button>
                </div>
            </div>
        </div>
        {{-- Tanggal selesai semester --}}
        <div class="relative block text-sm font-medium" x-data="datePicker(@js(old('end_date', $r?->end_date?->format('Y-m-d'))))"
             x-effect="if (!startDate) { min = ''; max = ''; value = ''; } else { min = addDays(startDate, 1); max = addDays(startDate, 240); } if (value && ((min && value < min) || (max && value > max))) value = '';"
             @keydown.escape.window="open = false" @click.outside="open = false">
            <span>Tanggal selesai semester</span>
            <input type="hidden" name="end_date" :value="value">
            <button type="button" @click="toggle(startDate ? addDays(startDate, 140) : '')" :disabled="!startDate" :aria-expanded="open"
                    class="mt-1 flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3 py-2 text-left font-normal disabled:cursor-not-allowed disabled:bg-slate-50">
                <span x-text="value ? label : (startDate ? 'Belum diisi' : 'Isi tanggal mulai dulu')" :class="value ? '' : 'text-slate-400'"></span>
                <svg class="h-5 w-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
            </button>
            <div x-show="open" x-transition.origin.top.left x-cloak
                 class="absolute z-30 mt-2 w-72 rounded-2xl bg-white p-3 shadow-xl ring-1 ring-slate-200">
                <div class="mb-2 flex items-center justify-between">
                    <button type="button" @click="shift(-1)" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Bulan sebelumnya">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <span class="text-sm font-semibold text-slate-900" x-text="title"></span>
                    <button type="button" @click="shift(1)" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Bulan berikutnya">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 text-center text-xs font-semibold text-slate-400">
                    <template x-for="h in hari" :key="h"><span class="py-1" x-text="h"></span></template>
                </div>
                <div class="grid grid-cols-7 gap-y-1 text-center text-sm">
                    <template x-for="c in cells" :key="c.iso">
                        <button type="button" @click="pick(c.iso)" x-text="c.day" :disabled="c.disabled"
                                class="mx-auto h-9 w-9 rounded-full font-normal transition"
                                :class="c.disabled ? 'cursor-not-allowed text-slate-300 line-through opacity-50' : (c.iso === value ? 'bg-brand-600 font-semibold text-white' : (c.other ? 'text-slate-300 hover:bg-slate-100' : 'text-slate-800 hover:bg-brand-50') + (isToday(c.iso) && c.iso !== value ? ' ring-1 ring-brand-400' : ''))"></button>
                    </template>
                </div>
                <div class="mt-2 flex justify-between border-t border-slate-100 pt-2 text-sm">
                    <button type="button" @click="value = ''; open = false" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100">Kosongkan</button>
                    <button type="button" @click="today()" class="rounded-lg px-2 py-1 font-semibold text-brand-600 hover:bg-brand-50">Hari ini</button>
                </div>
            </div>
        </div>
        <p class="text-xs text-slate-500 sm:col-span-3">Tanggal mulai sesuai kalender akademik kampus; bulannya menjadi acuan laporan dan arsip semester.
            Bisa dipilih: <strong class="text-slate-700" x-text="term === 'ganjil' ? 'Jun–Des ' + year : 'Des ' + year + ' – Agu ' + (year + 1)"></strong>.
            Kosong = bawaan <strong class="text-slate-700" x-text="term === 'ganjil' ? '1 September ' + year : '1 Februari ' + (year + 1)"></strong>.
            Tanggal selesai dipakai untuk indikator semester berjalan di dashboard.</p>
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_transition_month" value="0">
        <input type="checkbox" name="is_transition_month" value="1" @checked(old('is_transition_month', $r?->is_transition_month))>
        Bulan pergantian semester (laporan menyertakan Perkembangan Akademik)
    </label>

    <fieldset class="space-y-3">
        <legend class="text-sm font-semibold">Dokumen akademik <span class="font-normal text-slate-500">(PDF, JPG, PNG, WebP · maks 5 MB/file)</span></legend>
        @foreach ($slots as $slot)
            <x-file-drop :name="'docs['.$slot->value.'][]'" :label="$slot->label()" compact/>
        @endforeach
    </fieldset>

    <div class="flex justify-end gap-2">
        <a href="{{ route('academic.index') }}" class="btn-ghost">Batal</a>
        <button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
    </div>
</form>
