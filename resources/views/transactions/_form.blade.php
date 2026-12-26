@php
    $t = $transaction;
    $catJson = $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'pocket' => $c->pocket->value])->values();
@endphp
<form method="POST" action="{{ $t ? route('transactions.update', $t) : route('transactions.store') }}" enctype="multipart/form-data"
      x-data="{ pocket: @js(old('pocket', $t?->pocket?->value ?? 'living')), cats: @js($catJson), cat: @js((string) old('category_id', $t?->category_id)), itemsTotal: null, fmt(c) { return 'Rp ' + (Number(c) / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 }); } }"
      x-effect="if (!cats.filter(c => c.pocket === pocket).some(c => String(c.id) === String(cat))) cat = String((cats.find(c => c.pocket === pocket) || {}).id ?? '')"
      class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf @if ($t) @method('PUT') @endif
    <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="relative block text-sm font-medium" x-data="datePicker(@js(old('tx_date', $t?->tx_date?->format('Y-m-d') ?? now()->format('Y-m-d'))))"
             @keydown.escape.window="open = false" @click.outside="open = false">
            <span class="req">Tanggal transaksi</span>
            <input type="hidden" name="tx_date" :value="value">
            <button type="button" @click="open = !open" :aria-expanded="open"
                    class="mt-1 flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3 py-2 text-left font-normal">
                <span x-text="label"></span>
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
                        <button type="button" @click="pick(c.iso)" x-text="c.day"
                                class="mx-auto h-9 w-9 rounded-full font-normal transition"
                                :class="c.iso === value ? 'bg-brand-600 font-semibold text-white' : (c.other ? 'text-slate-300 hover:bg-slate-100' : 'text-slate-800 hover:bg-brand-50') + (isToday(c.iso) && c.iso !== value ? ' ring-1 ring-brand-400' : '')"></button>
                    </template>
                </div>
                <div class="mt-2 flex justify-end border-t border-slate-100 pt-2 text-sm">
                    <button type="button" @click="today()" class="rounded-lg px-2 py-1 font-semibold text-brand-600 hover:bg-brand-50">Hari ini</button>
                </div>
            </div>
        </div>
        <div class="block text-sm font-medium" x-data="rupiahInput(@js(old('amount', $t?->amount)))">
            <label for="amount_display" class="req">Nominal (Rp)</label>
            <input type="text" id="amount_display" inputmode="numeric" autocomplete="off" placeholder="Rp 0"
                   x-show="itemsTotal === null" :disabled="itemsTotal !== null" :required="itemsTotal === null"
                   :value="display" @input="onInput($event)" class="mt-1 w-full rounded-lg border-slate-300" autofocus>
            <input type="hidden" name="amount" :value="raw" :disabled="itemsTotal !== null">
            <div x-show="itemsTotal !== null" x-cloak class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-900" x-text="itemsTotal === null ? '' : fmt(itemsTotal)"></div>
            <p x-show="itemsTotal !== null" x-cloak class="mt-1 text-xs font-normal text-slate-500">Dihitung otomatis dari rincian belanja.</p>
        </div>
        <label class="block text-sm font-medium"><span class="req">Pos dana</span>
            <select name="pocket" x-model="pocket" class="mt-1 w-full rounded-lg border-slate-300" required>
                @foreach ($pockets as $p) <option value="{{ $p->value }}">{{ $p->label() }}</option> @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium"><span class="req">Kategori</span>
            <select name="category_id" x-model="cat" class="mt-1 w-full rounded-lg border-slate-300" required>
                <template x-for="c in cats.filter(c => c.pocket === pocket)" :key="c.id">
                    <option :value="String(c.id)" x-text="c.name" :selected="String(c.id) === String(cat)"></option>
                </template>
            </select>
        </label>
        <label class="block text-sm font-medium"><span class="req">Metode bayar</span>
            <select name="payment_method" class="mt-1 w-full rounded-lg border-slate-300" required>
                @foreach ($methods as $m) <option value="{{ $m->value }}" @selected(old('payment_method', $t?->payment_method?->value) === $m->value)>{{ $m->label() }}</option> @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Merchant / penerima
            <input type="text" name="merchant" value="{{ old('merchant', $t?->merchant) }}" class="mt-1 w-full rounded-lg border-slate-300">
        </label>
    </div>

    <label class="block text-sm font-medium"><span class="req">Deskripsi singkat</span>
        <input type="text" name="description" value="{{ old('description', $t?->description) }}" maxlength="255" class="mt-1 w-full rounded-lg border-slate-300" required>
    </label>

    @include('transactions._items')

    <x-file-drop name="receipts[]" label="Bukti pembayaran"/>

    <label class="block text-sm font-medium">Jika tanpa struk
        <select name="receipt_status" class="mt-1 w-full rounded-lg border-slate-300 sm:w-1/2">
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(old('receipt_status', $t?->receipt_status?->value) === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <span class="text-xs font-normal text-slate-500">Status otomatis menjadi "Ada Struk" saat file diunggah.</span>
    </label>

    <details class="text-sm" @if (old('report_year', $t && ($t->report_month !== $t->tx_date->month || $t->report_year !== $t->tx_date->year) ? 1 : null)) open @endif>
        <summary class="cursor-pointer text-slate-600">Lanjutan: periode laporan berbeda dari tanggal transaksi</summary>
        <div class="mt-2 grid grid-cols-2 gap-3 sm:w-1/2">
            <input type="number" name="report_month" min="1" max="12" placeholder="Bulan (1-12)" value="{{ old('report_month', $t?->report_month) }}" class="rounded-lg border-slate-300">
            <input type="number" name="report_year" placeholder="Tahun" value="{{ old('report_year', $t?->report_year) }}" class="rounded-lg border-slate-300">
        </div>
        <p class="mt-1 text-xs text-slate-500">Kosongkan untuk mengikuti tanggal transaksi.</p>
    </details>

    <div class="flex justify-end gap-2">
        <a href="{{ route('transactions.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Batal</a>
        <button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
    </div>
</form>
