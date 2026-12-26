@use('App\Enums\Pocket')
@php
    $d = $disbursement;
    $startMonth = (int) old('coverage_start_month', $d?->coverage_start_month ?? $d?->received_at?->month ?? now()->month);
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
@endphp
<form method="POST" action="{{ $d ? route('funding.update', $d) : route('funding.store') }}" enctype="multipart/form-data"
      x-data="fundingForm(@js(['year' => (int) old('period_year', $d?->period_year ?? now()->year), 'start' => $startMonth, 'n' => (int) old('coverage_months', $d?->coverage_months ?? 12), 'pocket' => old('pocket', $d?->pocket?->value ?? 'living'), 'term' => old('semester_term', $d?->semester_term ?? 'ganjil')]))"
      class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
    @csrf @if ($d) @method('PUT') @endif
    <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium"><span class="req">Pos dana</span>
            <select name="pocket" x-model="pocket" class="mt-1 w-full rounded-lg border-slate-300" required>
                @foreach (Pocket::cases() as $p)
                    <option value="{{ $p->value }}">{{ $p->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium"><span class="req" x-text="pocket === 'ukt' ? 'Tahun akademik (tahun awal)' : 'Tahun periode beasiswa'">Tahun periode beasiswa</span>
            <input type="number" name="period_year" x-model.number="year" class="mt-1 w-full rounded-lg border-slate-300" required>
            <span class="text-xs font-normal text-slate-500" x-show="pocket === 'ukt' && year" x-cloak>Tahun akademik <strong class="text-brand-700" x-text="year + '/' + (year + 1)"></strong></span>
        </label>
        <div class="block text-sm font-medium" x-data="rupiahInput(@js(old('amount', $d?->amount)))">
            <label for="amount_display" class="req">Nominal aktual</label>
            <input type="text" id="amount_display" inputmode="numeric" autocomplete="off" placeholder="Rp 0"
                   :value="display" @input="onInput($event)" class="mt-1 w-full rounded-lg border-slate-300" required>
            <input type="hidden" name="amount" :value="raw">
        </div>
        <div class="relative block text-sm font-medium" x-data="datePicker(@js(old('received_at', $d?->received_at?->format('Y-m-d') ?? now()->format('Y-m-d'))))"
             @keydown.escape.window="open = false" @click.outside="open = false">
            <span class="req">Tanggal terima</span>
            <input type="hidden" name="received_at" :value="value">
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
                <div class="mt-2 flex justify-between border-t border-slate-100 pt-2 text-sm">
                    <button type="button" @click="value = ''; open = false" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100">Hapus</button>
                    <button type="button" @click="today()" class="rounded-lg px-2 py-1 font-semibold text-brand-600 hover:bg-brand-50">Hari ini</button>
                </div>
            </div>
        </div>
        {{-- UKT/SPP: pilih semester, bukan bulan --}}
        <div class="contents" x-show="pocket === 'ukt'" x-cloak>
            <label class="block text-sm font-medium"><span class="req">Semester</span>
                <select name="semester_term" x-model="term" :disabled="pocket !== 'ukt'" class="mt-1 w-full rounded-lg border-slate-300" required>
                    <option value="ganjil">Ganjil</option>
                    <option value="genap">Genap</option>
                </select>
                <span class="text-xs font-normal text-slate-500">UKT/SPP dibayar per semester.
                    <strong class="text-brand-700" x-show="year" x-text="'Semester ' + (term === 'genap' ? 'Genap' : 'Ganjil') + ' ' + year + '/' + (year + 1)"></strong></span>
            </label>
            <div class="hidden sm:block"></div>
        </div>
        {{-- Biaya Hidup: envelope bulanan --}}
        <div class="contents" x-show="pocket === 'living'" x-cloak>
        <label class="block text-sm font-medium"><span class="req">Mulai bulan cakupan</span>
            <select name="coverage_start_month" x-model.number="start" :disabled="pocket !== 'living'" class="mt-1 w-full rounded-lg border-slate-300" required>
                @foreach ($bulan as $i => $nama)
                    <option value="{{ $i + 1 }}">{{ $nama }}</option>
                @endforeach
            </select>
            <span class="text-xs font-normal text-slate-500">Envelope dihitung dari bulan ini pada tahun periode (mis. Juli untuk periode Juli–Desember).</span>
        </label>
        <label class="block text-sm font-medium"><span class="req">Cakupan (bulan)</span>
            <input type="number" name="coverage_months" min="1" max="24" x-model.number="n" :disabled="pocket !== 'living'" class="mt-1 w-full rounded-lg border-slate-300" required>
            <span class="text-xs font-normal text-slate-500">Biaya Hidup dipecah ke N envelope bulanan.
                <template x-if="preview"><strong class="text-brand-700" x-text="'Envelope: ' + preview"></strong></template></span>
        </label>
        </div>
        <label class="block text-sm font-medium">Rekening tujuan
            <input type="text" name="destination_account" value="{{ old('destination_account', $d?->destination_account) }}" class="mt-1 w-full rounded-lg border-slate-300">
        </label>
    </div>
    <label class="block text-sm font-medium">Catatan
        <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300">{{ old('notes', $d?->notes) }}</textarea>
    </label>
    <x-file-drop name="proofs[]" label="Bukti transfer / SK Penerima"/>

    <div class="flex justify-end gap-2">
        <a href="{{ $d ? route('funding.show', $d) : route('funding.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Batal</a>
        <button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
    </div>
</form>
