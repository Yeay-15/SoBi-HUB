@php
    // Baris awal: input lama (setelah galat validasi) atau rincian tersimpan.
    $rawItems = old('items', $t ? $t->items->map(fn ($i) => [
        'name' => $i->name,
        'quantity' => (string) $i->quantity,
        'unit' => $i->unit,
        'unit_price' => (string) $i->unit_price,
        'category_id' => $i->category_id,
    ])->all() : []);

    $initialRows = collect(is_array($rawItems) ? $rawItems : [])->filter(fn ($r) => is_array($r))->map(function ($r) {
        $trim = fn (string $n) => str_contains($n, '.') ? rtrim(rtrim($n, '0'), '.') : $n; // "2500.00" -> "2500", "100" tetap "100"
        $price = $trim((string) ($r['unit_price'] ?? ''));

        return [
            'name' => (string) ($r['name'] ?? ''),
            'qty' => $trim((string) ($r['quantity'] ?? '')),
            'unit' => (string) ($r['unit'] ?? ''),
            'price' => $price,
            'cat' => (string) ($r['category_id'] ?? ''),
        ];
    })->values()->all();
@endphp
<div class="rounded-xl border border-slate-200 p-3 text-sm"
     x-data="{
        open: @js($initialRows !== []),
        rows: @js($initialRows).map((r, i) => ({ ...r, k: i, priceDisplay: '' })),
        seq: 1000,
        init() { this.rows.forEach((r) => this.setPrice(r, r.price.replace('.', ','))); },
        add() { this.rows.push({ k: this.seq++, name: '', qty: '1', unit: '', price: '', priceDisplay: '', cat: '' }); this.open = true; },
        remove(i) { this.rows.splice(i, 1); },
        setPrice(r, v) {
            const t = String(v).replace(/[^\d,]/g, '');
            const [int, ...rest] = t.split(',');
            const dec = rest.join('').slice(0, 2);
            const digits = int.replace(/^0+(?=\d)/, '');
            r.price = digits ? digits + (dec ? '.' + dec : '') : '';
            r.priceDisplay = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (t.includes(',') ? ',' + dec : '') : '';
        },
        filled(r) { return r.name.trim() !== '' || String(r.qty).trim() !== '' || r.price !== ''; },
        cents(r) {
            const q = Math.round((parseFloat(String(r.qty).replace(',', '.')) || 0) * 100);
            const p = Math.round((parseFloat(r.price) || 0) * 100);
            return Number((BigInt(q) * BigInt(p) + 50n) / 100n);
        },
        get active() { return this.rows.filter((r) => this.filled(r)); },
        get total() { return this.active.reduce((s, r) => s + this.cents(r), 0); },
     }"
     x-effect="itemsTotal = active.length ? total : null">
    {{-- ganti pos dana => kategori item yang tidak sepos dikembalikan ke "ikuti kategori transaksi" --}}
    <span class="hidden" x-effect="rows.forEach((r) => { if (r.cat && !cats.some((c) => String(c.id) === String(r.cat) && c.pocket === pocket)) r.cat = ''; })"></span>
    <div class="flex items-center justify-between gap-2">
        <button type="button" @click="open = !open" class="flex items-center gap-2 text-left font-medium text-slate-700" :aria-expanded="open">
            <svg class="h-4 w-4 transition" :class="open && 'rotate-90'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            Rincian belanja <span class="font-normal text-slate-500">(opsional)</span>
            <span x-show="active.length" x-cloak class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700" x-text="active.length + ' item'"></span>
        </button>
        <span x-show="active.length" x-cloak class="font-semibold text-slate-900" x-text="fmt(total)"></span>
    </div>

    <div x-show="open" x-cloak class="mt-3 space-y-3">
        <p class="text-xs text-slate-500">Isi bila satu struk berisi banyak barang. Nominal transaksi otomatis dijumlahkan dari item, dan grafik kategori memakai kategori tiap item. Kosongkan untuk pengeluaran biasa (bensin, parkir, dll).</p>

        <template x-for="(r, i) in rows" :key="r.k">
            <div class="grid grid-cols-12 items-end gap-2 rounded-lg bg-slate-50 p-2">
                <label class="col-span-12 sm:col-span-3 text-xs font-medium text-slate-600">Nama item
                    <input type="text" :name="'items[' + i + '][name]'" x-model="r.name" maxlength="150" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="col-span-3 sm:col-span-1 text-xs font-medium text-slate-600">Jumlah
                    <input type="text" inputmode="decimal" :name="'items[' + i + '][quantity]'" x-model="r.qty" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="col-span-4 sm:col-span-1 text-xs font-medium text-slate-600">Satuan
                    <input type="text" list="satuan-item" :name="'items[' + i + '][unit]'" x-model="r.unit" maxlength="20" placeholder="kg" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="col-span-5 sm:col-span-2 text-xs font-medium text-slate-600">Harga satuan
                    <input type="text" inputmode="numeric" autocomplete="off" placeholder="Rp 0" :value="r.priceDisplay" @input="setPrice(r, $event.target.value); $event.target.value = r.priceDisplay" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <input type="hidden" :name="'items[' + i + '][unit_price]'" :value="r.price">
                </label>
                <label class="col-span-12 sm:col-span-3 text-xs font-medium text-slate-600">Kategori
                    <select :name="'items[' + i + '][category_id]'" x-model="r.cat" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Ikuti kategori transaksi</option>
                        <template x-for="c in cats.filter((c) => c.pocket === pocket)" :key="c.id">
                            <option :value="String(c.id)" x-text="c.name" :selected="String(c.id) === String(r.cat)"></option>
                        </template>
                    </select>
                </label>
                <div class="col-span-12 flex items-center justify-between gap-2 sm:col-span-2 sm:justify-end">
                    <span class="text-sm font-semibold text-slate-800" x-text="fmt(cents(r))"></span>
                    <button type="button" @click="remove(i)" class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" aria-label="Hapus item">Hapus</button>
                </div>
            </div>
        </template>

        <datalist id="satuan-item">
            @foreach (['pcs', 'bks', 'kg', 'gr', 'ltr', 'ml', 'btl', 'klg', 'dus', 'pak', 'btg', 'bh', 'porsi', 'lembar'] as $u) <option value="{{ $u }}"></option> @endforeach
        </datalist>

        <button type="button" @click="add()" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50">+ Tambah item</button>
    </div>
</div>
