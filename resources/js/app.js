import Alpine from 'alpinejs';

window.Alpine = Alpine;

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Form dana masuk: pratinjau rentang bulan envelope. */
Alpine.data('fundingForm', (cfg) => ({
    year: cfg.year,
    start: cfg.start,
    n: cfg.n,
    pocket: cfg.pocket,
    term: cfg.term,
    get preview() {
        const n = Math.max(1, parseInt(this.n) || 1);
        const y = parseInt(this.year);
        const s = parseInt(this.start);
        if (!y || !s) return '';
        const last = s - 1 + n - 1;
        const from = `${BULAN[s - 1]} ${y}`;
        const to = `${BULAN[last % 12]} ${y + Math.floor(last / 12)}`;
        return n === 1 ? from : `${from} – ${to}`;
    },
}));

/** Input Rupiah: tampil "Rp 4.500.000", nilai asli (4500000) dikirim lewat input hidden. */
Alpine.data('rupiahInput', (initial) => ({
    display: '',
    raw: '',
    init() {
        if (initial !== null && initial !== '' && initial !== undefined) {
            const num = Number(initial);
            if (!Number.isNaN(num)) {
                this.format((Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/0+$/, '')).replace('.', ','));
            }
        }
    },
    format(value) {
        const v = String(value).replace(/[^\d,]/g, '');
        const hasComma = v.includes(',');
        const [intPart, ...rest] = v.split(',');
        const dec = rest.join('').slice(0, 2);
        const digits = intPart.replace(/^0+(?=\d)/, '');
        const grouped = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        this.raw = digits ? digits + (dec ? '.' + dec : '') : '';
        this.display = digits || hasComma ? 'Rp ' + (grouped || '0') + (hasComma ? ',' + dec : '') : '';
    },
    onInput(e) {
        this.format(e.target.value);
        e.target.value = this.display;
    },
}));

/** Pemilih tanggal bergaya modern, bahasa Indonesia. Nilai dikirim sebagai Y-m-d. */
Alpine.data('datePicker', (initial) => ({
    open: false,
    value: initial || '',
    min: '', // opsional: batas awal (Y-m-d); tanggal sebelum ini tidak bisa dipilih
    max: '', // opsional: batas akhir (Y-m-d)
    viewYear: 0,
    viewMonth: 0,
    hari: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
    init() {
        const d = this.parse(this.value) ?? new Date();
        this.viewYear = d.getFullYear();
        this.viewMonth = d.getMonth();
    },
    parse(s) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
    },
    iso(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    },
    get label() {
        const d = this.parse(this.value);
        return d ? `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}` : 'Pilih tanggal';
    },
    get title() {
        return `${BULAN[this.viewMonth]} ${this.viewYear}`;
    },
    get cells() {
        const first = new Date(this.viewYear, this.viewMonth, 1);
        const offset = (first.getDay() + 6) % 7; // minggu mulai Senin
        return Array.from({ length: 42 }, (_, i) => {
            const d = new Date(this.viewYear, this.viewMonth, 1 - offset + i);
            const iso = this.iso(d);
            return { iso, day: d.getDate(), other: d.getMonth() !== this.viewMonth, disabled: this.blocked(iso) };
        });
    },
    shift(n) {
        const d = new Date(this.viewYear, this.viewMonth + n, 1);
        this.viewYear = d.getFullYear();
        this.viewMonth = d.getMonth();
    },
    /** Geser tanggal Y-m-d sebanyak n hari (hasil Y-m-d). */
    addDays(iso, n) {
        const d = this.parse(iso);
        if (!d) return '';
        d.setDate(d.getDate() + n);
        return this.iso(d);
    },
    blocked(iso) {
        return (!!this.min && iso < this.min) || (!!this.max && iso > this.max);
    },
    pick(iso) {
        if (this.blocked(iso)) return;
        this.value = iso;
        this.open = false;
    },
    /** Buka/tutup; bila belum ada nilai, kalender dibuka di bulan petunjuk (mis. tanggal bawaan semester). */
    toggle(hintIso) {
        if (!this.open && !this.value) {
            const h = this.parse(hintIso);
            if (h) {
                this.viewYear = h.getFullYear();
                this.viewMonth = h.getMonth();
            }
        }
        this.open = !this.open;
    },
    today() {
        const t = new Date();
        this.viewYear = t.getFullYear();
        this.viewMonth = t.getMonth();
        this.pick(this.iso(t));
    },
    isToday(iso) {
        return iso === this.iso(new Date());
    },
}));

/** Unggah file: zona seret-lepas, tombol biru, daftar file dengan tombol hapus. */
Alpine.data('fileUpload', (multiple = true) => ({
    multiple,
    files: [],
    dragging: false,
    maxBytes: 5 * 1024 * 1024,
    sync() {
        this.files = [...this.$refs.input.files];
    },
    add(list) {
        const incoming = [...list];
        const keep = this.multiple ? [...this.$refs.input.files] : [];
        const dt = new DataTransfer();
        [...keep, ...(this.multiple ? incoming : incoming.slice(0, 1))].forEach((f) => dt.items.add(f));
        this.$refs.input.files = dt.files;
        this.sync();
    },
    remove(i) {
        const dt = new DataTransfer();
        this.files.forEach((f, k) => k !== i && dt.items.add(f));
        this.$refs.input.files = dt.files;
        this.sync();
    },
    size(f) {
        return f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB';
    },
}));

/** Toast kecil di pojok kanan bawah. */
function toast(message, type = 'ok') {
    const el = document.createElement('div');
    el.className = 'toast ' + (type === 'error' ? 'toast-error' : 'toast-ok');
    el.setAttribute('role', 'status');
    el.textContent = message;
    document.body.appendChild(el);
    requestAnimationFrame(() => el.classList.add('toast-in'));
    setTimeout(() => {
        el.classList.remove('toast-in');
        setTimeout(() => el.remove(), 250);
    }, 2800);
}

/**
 * Form [data-ajax]: kirim lewat fetch, lalu ganti bagian [data-refresh] dengan versi terbaru dari server
 * tanpa memuat ulang halaman, jadi posisi scroll tetap. Bila gagal jaringan, kembali ke submit biasa.
 */
document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form[data-ajax]');
    if (!form) return;
    e.preventDefault();

    const btn = e.submitter;
    if (btn) btn.disabled = true;
    const row = form.dataset.row;

    try {
        const res = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        });
        const data = await res.json().catch(() => null);

        if (!res.ok) {
            const first = data?.errors ? Object.values(data.errors).flat()[0] : null;
            toast(first || data?.message || 'Gagal menyimpan. Coba lagi.', 'error');
            if (btn) btn.disabled = false;
            return;
        }

        const html = await (await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        document.querySelectorAll('[data-refresh]').forEach((el) => {
            const fresh = doc.querySelector(`[data-refresh="${el.dataset.refresh}"]`);
            if (fresh) el.replaceWith(fresh);
        });

        if (row) {
            const li = document.querySelector(`li[data-row="${row}"]`);
            if (li) {
                li.classList.add('flash');
                setTimeout(() => li.classList.remove('flash'), 1400);
            }
        }
        toast(data?.message || 'Tersimpan.');
    } catch (err) {
        form.submit(); // cadangan: submit biasa
    }
});

Alpine.start();
