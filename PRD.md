# PRD: SoBiHub - Dashboard Keuangan, Aktivitas & Laporan Beasiswa Pertamina Sobat Bumi

* **Versi Dokumen:** 1.0
* **Tanggal:** 18 Desember 2026
* **Target Awal:** Personal Awardee (Single-User, siap diperluas ke Multi-Awardee)
* **Pemilik Produk (Seed Profile):** Gilang Akbar Hadikosyah (NIM 240170133), S1 Teknik Informatika Angkatan 2024, Universitas Malikussaleh (UNIMAL).

---

## 1. Latar Belakang, Masalah & Tujuan Produk

### Masalah yang Diselesaikan
1. **Ketidaksinkronan Arus Kas vs Periode Laporan:** Dana tahun 2026 cair sekaligus per tahun (*lump-sum*) di akhir tahun, sementara kewajiban laporan evaluasi bersifat **bulanan** sehingga rawan membingungkan antara sisa dana riil dan jatah pemakaian per bulan.
2. **Dua Pos Dana Berbeda:** Bantuan **UKT/SPP** dan **Biaya Hidup** harus dipisah pembukuannya agar dana UKT tidak tercampur dengan pengeluaran harian (makan, kos, kuota, buku).
3. **Bukti & Dokumentasi Tersebar:** Struk belanja (PDF/foto), bukti bayar UKT, KRS/KHS, serta dokumentasi kegiatan kampus maupun program lingkungan sering tercecer di galeri/chat saat waktu pelaporan tiba.
4. **Rekap Manual Berulang:** Menyusun narasi kegiatan, menghitung total pengeluaran, menggabungkan struk, dan menyiapkan lampiran setiap bulan memakan waktu lama dan rentan salah hitung.

### Tujuan & Metrik Keberhasilan
* Mencatat satu pengeluaran beserta unggahan foto/PDF struk dalam waktu **< 30 detik** (nyaman lewat HP maupun laptop).
* Menampilkan **Sisa Dana Sobat Bumi** secara *real-time* (keseluruhan, per pos, dan dibanding plafon bulanan).
* Menghasilkan paket laporan bulanan/semesteran siap kumpul dalam **< 2 menit** tanpa hitung ulang di spreadsheet terpisah.

---

## 2. Ruang Lingkup (Scope)

* **v1.0 (MVP - Fokus Penggunaan Sendiri):** Pencatatan pencairan tahunan, pemisahan 2 pos dana, alokasi bulanan virtual, pengeluaran + unggah struk, log aktivitas & *Green Initiative*, data akademik (KRS/KHS/IPK), arsip dokumen, checklist kesiapan laporan, dan ekspor PDF/Excel/Markdown/ZIP.
* **v1.5 (Enhancement):** Tampilan *installable* PWA mobile (kamera langsung ke form struk), OCR opsional untuk baca nominal struk otomatis, dan generator Nota Pengganti PDF untuk pengeluaran kecil tanpa struk.
* **v2.0 (Opsional Multi-User):** Dukungan multi-awardee jika ingin dipakai bersama teman penerima Sobat Bumi di kampus dengan login terpisah dan peran Korwil/reviewer.

---

## 3. Arsitektur Keuangan Dual-Pocket & Skema Cair Tahunan

Agar sistem menangani dana cair sekaligus per tahun dengan akurat, keuangan dipisah menjadi **dua lapisan**:

1. **Kas Masuk Aktual (*Cash In*):** Mencatat kapan dana benar-benar diterima di rekening (misal pencairan 1× untuk 1 tahun penuh).
2. **Alokasi Anggaran Bulanan (*Virtual Envelope*):** Memecah dana Biaya Hidup tahunan menjadi jatah bulanan virtual untuk keperluan laporan bulanan.

| Komponen | Sumber / Rumus | Fungsi di Laporan |
| :--- | :--- | :--- |
| **Total Saldo Sobat Bumi** | $\sum \text{Dana Masuk Aktual} - \sum \text{Total Pengeluaran}$ | Memantau sisa seluruh dana beasiswa yang masih dipegang |
| **Sisa Pos Biaya Hidup** | $\sum \text{Masuk (Biaya Hidup)} - \sum \text{Keluar (Biaya Hidup)}$ | Kontrol utama biaya hidup hingga pencairan tahun berikutnya |
| **Sisa Pos UKT / SPP** | $\sum \text{Masuk (UKT)} - \sum \text{Keluar (UKT)}$ | Memastikan anggaran UKT semester mendatang aman |
| **Plafon Bulanan Virtual** | $\frac{\text{Total Cair Biaya Hidup Tahunan}}{\text{Jumlah Bulan Cakupan (default 12)}}$ | Batas acuan pemakaian bulan berjalan (bisa *override* manual) |
| **Sisa Plafon Bulan Ini** | `Plafon Bulan Ini + Carry-Over - Realisasi Bulan Ini` | Indikator hemat / *overbudget* (dengan *toggle* carry-over aktif/nonaktif) |
| **Estimasi Runway** | $\frac{\text{Sisa Pos Biaya Hidup}}{\text{Rata-rata Pengeluaran per Bulan}}$ | Perkiraan dana cukup untuk berapa bulan lagi |

---

## 4. Spesifikasi Fitur Lengkap per Modul

### Modul 1 - Dashboard Ringkasan
* **4 Kartu Saldo Utama:** Total Sisa Dana Sobat Bumi, Sisa Pos Biaya Hidup, Sisa Pos UKT, dan Realisasi vs Plafon Bulan Berjalan (lengkap dengan *progress bar*).
* **Indikator Runway & Status Laporan:** Peringatan visual jika laju pengeluaran melebihi plafon, status laporan bulan ini (`Belum Dibuat`, `Draft`, `Sudah Dilaporkan`), serta hitung mundur tanggal batas lapor.
* **Grafik Interaktif:** Tren pengeluaran bulanan per kategori (*bar/donut chart*) dan perbandingan realisasi vs plafon bulanan sepanjang tahun periode.
* **Checklist Kesiapan Cepat:** Menampilkan poin yang belum lengkap untuk laporan bulan berjalan (misal: "2 transaksi belum ada struk", "Belum ada kegiatan lingkungan bulan ini").
* **Aksi Cepat (*Quick Action*):** Tombol `+ Catat Pengeluaran`, `+ Catat Kegiatan`, dan `Generate Laporan`.

### Modul 2 - Profil, Identitas & Perkembangan Akademik
* **Data Identitas Terintegrasi (Otomatis masuk ke header laporan):** Nama lengkap, NIM, program studi, fakultas, perguruan tinggi, angkatan beasiswa, nama/kontak Korwil, dan status keaktifan kuliah (`Aktif`, `Cuti dengan Izin Tertulis`, `Lulus`).
* **Tracker Akademik per Semester:**
  * Input Semester, Tahun Akademik, Jumlah SKS, IPS, dan IPK Kumulatif.
  * *Badge status otomatis* terhadap ambang batas minimal (default configurable `>= 3,00`): `Aman`, `Waspada`, atau `Di Bawah Standar`.
* **Slot Dokumen Akademik Eksplisit:** Slot unggahan terpisah untuk **KRS**, **KHS**, **Transkrip Nilai**, dan **Invoice/Tagihan UKT** per semester.
* **Pengingat Pergantian Semester:** Flag bulan awal/akhir semester agar sistem otomatis menyertakan bagian Perkembangan Akademik di checklist & generator laporan.

### Modul 3 - Manajemen Dana Masuk (*Funding & Allocation*)
* **Pencatatan Pencairan:** Input tahun/periode beasiswa, pos dana (`Biaya Hidup`, `UKT/SPP`, atau pos opsional `Pendanaan Program Lingkungan`), nominal aktual, tanggal terima, rekening tujuan, catatan, serta unggah **SK Penerima / Bukti Transfer**.
* **Auto-Generator Envelope Bulanan:** Ketika 1 pencairan tahunan Biaya Hidup diinput (contoh cakupan 12 bulan mulai Desember 2026–November 2027), sistem otomatis membuat 12 baris alokasi bulanan yang dapat disesuaikan nominalnya jika ada bulan proporsional (*prorate*) atau sisa pembulatan.
* **Penyesuaian / Koreksi Dana:** Mendukung catatan *refund*/kelebihan bayar UKT (jika nominal UKT aktual lebih rendah dari bantuan) dan penyesuaian saldo awal.

### Modul 4 - Pengeluaran & Receipt Vault
* **Form Input Pengeluaran:**
  * Tanggal transaksi, nominal, pos (`Biaya Hidup` atau `UKT/SPP`), kategori baku: `Makan & Konsumsi`, `Kos / Tempat Tinggal`, `Kuota Internet & Telekomunikasi`, `Buku & ATK`, `Transportasi`, `Penunjang Perkuliahan`, `UKT / SPP`, `Lainnya`.
  * Metode bayar (`QRIS`, `Transfer`, `E-Wallet`, `Tunai`), nama merchant/penerima, serta deskripsi ringkas (otomatis terpakai di tabel laporan).
* **Unggah Bukti Pembayaran (Multi-File):** Mendukung `PDF`, `JPG`, `PNG`, dan `WebP` dengan *inline preview* (modal lightbox / PDF viewer), kompresi gambar otomatis sisi server, serta batas ukuran yang aman (misal 5 MB/file).
* **Status Bukti Cerdas:**
  * `Ada Struk` (normal)
  * `Menunggu Struk` (masuk daftar peringatan dashboard)
  * `Tanpa Struk (Nota Mandiri)` - mengakomodasi pengeluaran kecil seperti warung makan/ojek yang tidak mengeluarkan nota, dengan opsi membuat *PDF Pernyataan Pengeluaran Mandiri* sederhana otomatis.
* **Utilitas Manajemen:** Filter multi-kriteria (periode, pos, kategori, status bukti), pencarian deskripsi, deteksi potensi transaksi duplikat (tanggal & nominal sama), serta **Impor CSV** untuk migrasi catatan lama.

### Modul 5 - Aktivitas, Pengembangan Diri & *Green Initiative*
* Satu modul terpadu dengan klasifikasi **Kategori Laporan**:
  * **Internal Kampus / Organisasi / Kepanitiaan**
  * **Prestasi & Kompetisi**
  * **Capacity & Character Building (PF)**
  * **Green Initiative - Aksi SoBi**
  * **Green Initiative - DEB SoBi**
  * **Green Initiative - Volunteering / Lingkungan Lainnya**
* **Field Kegiatan:** Judul, penyelenggara, peran (`Peserta`, `Panitia`, `Ketua`, `Relawan`, `Pemateri`), tanggal mulai–selesai, lokasi, **status progres** (`Rencana`, `Pelaksanaan`, `Evaluasi`, `Selesai`), ringkasan hasil/dampak.
* **Dokumentasi & Kepatuhan Atribut:** Unggah banyak foto/sertifikat/*screenshot* Zoom sekaligus, kolom *caption* untuk laporan, serta *checkbox* **`Menggunakan Atribut Sobat Bumi`** (PDH/rompi/lanyard/virtual background).

### Modul 6 - Pusat Arsip & Dokumen (*Explorer View*)
* Tampilan repositori dokumen terstruktur ala File Explorer dengan hierarki folder virtual `Tahun -> Semester/Bulan -> [Keuangan | Akademik | Kegiatan | SK & Resmi]`, lengkap dengan pilihan tampilan **List / Thumbnail Grid** dan tombol tambah dengan slot unggahan eksplisit.
* **Single Storage Reference:** Seluruh file yang diunggah lewat modul Dana Masuk, Pengeluaran, Akademik, maupun Kegiatan otomatis terindeks di sini tanpa menggandakan file fisik.

### Modul 7 - Report Generator & Submission Tracker
* **Pemilih Periode & Tipe:** `Laporan Bulanan`, `Laporan Semesteran`, dan `Rekap Tahunan`.
* **Pre-Flight Readiness Checklist:** Validasi otomatis sebelum ekspor (kelengkapan identitas, saldo tidak minus tanpa catatan, status bukti tiap transaksi, kehadiran minimal aktivitas/aksi lingkungan, KRS/KHS bila bulan pergantian semester, serta ketersediaan foto beratribut Sobat Bumi).
* **Live Preview & Editor Narasi:** Pratinjau satu halaman berisi seluruh komponen resmi. Draf narasi ter-generate otomatis dari catatan harian dan dapat disunting khusus untuk laporan tersebut tanpa mengubah data sumber.
* **Output Multi-Format:**
  1. **PDF Siap Kumpul:** Format rapi, tabel rincian keuangan, grid dokumentasi ber-*caption*, dan opsi menggabungkan seluruh lampiran struk + KRS/KHS di halaman akhir lengkap dengan penomoran halaman.
  2. **Excel (`.xlsx`) / CSV:** Berisi tab terpisah (*Ringkasan*, *Rincian Biaya Hidup*, *Rincian UKT*, *Log Aktivitas*).
  3. **Teks Siap Salin (*Copy-Friendly Markdown/Plain Text*):** Memudahkan *copy-paste* langsung ke isian form online portal Beasiswa Sobat Bumi.
  4. **Bundle ZIP:** Berisi PDF laporan ditambah folder terstruktur (`01_Struk/`, `02_Dokumentasi/`, `03_Akademik/`) berisi file asli.
* **Status & Snapshot Lock:** Alur status `Draft` -> `Siap Submit` -> `Sudah Dilaporkan` (dengan *JSON snapshot* beku).

### Modul 8 - Pengaturan & Audit Log
* Konfigurasi batas minimal IPK (`3,00`), tanggal jatuh tempo laporan bulanan, kontak/email Korwil, logo/kop header laporan, opsi *carry-over* saldo bulanan, dan kustomisasi kategori pengeluaran.
* **Backup & Export Data Penuh:** Tombol unduh arsip cadangan (dump database + seluruh folder file unggahan).
* **Activity Log:** Riwayat pembuatan/perubahan/penghapusan transaksi dan pergantian status laporan.

---

## 5. Rancangan Skema Database Inti

| Tabel | Kolom Kunci & Tipe Ringkas | Relasi / Catatan |
| :--- | :--- | :--- |
| `users` / `profiles` | `id`, `name`, `nim`, `program_study`, `university`, `cohort_year`, `academic_status`, `korwil_contact`, `gpa_threshold`, `report_due_day` | Menyimpan identitas & parameter kepatuhan |
| `funding_disbursements` | `id`, `profile_id`, `period_year`, `pocket` (`ukt`/`living`/`program`), `amount`, `received_at`, `coverage_months`, `receipt_path`, `notes` | Mencatat pencairan *lump-sum* tahunan aktual |
| `monthly_allocations` | `id`, `disbursement_id`, `year`, `month`, `allocated_amount`, `carry_over_amount`, `is_manual_override` | Hasil pecahan bulanan dari dana cair tahunan |
| `expense_categories` | `id`, `name`, `pocket` (`ukt`/`living`), `sort_order`, `is_active` | Kategori baku sesuai pos laporan PF |
| `transactions` | `id`, `profile_id`, `category_id`, `pocket`, `amount`, `tx_date`, `report_year`, `report_month`, `payment_method`, `merchant`, `description`, `receipt_status` (`attached`/`pending`/`self_declared`) | Transaksi pengeluaran (terhubung ke lampiran) |
| `academic_records` | `id`, `profile_id`, `semester_no`, `academic_year`, `status`, `sks`, `ips`, `ipk`, `is_transition_month` | Riwayat nilai & status keaktifan kuliah |
| `activities` | `id`, `profile_id`, `type` (`org`/`achievement`/`ccb`/`aksi_sobi`/`deb_sobi`/`volunteer`), `title`, `organizer`, `role`, `start_date`, `end_date`, `location`, `progress_status`, `summary` | Kegiatan kampus, CCB, dan *Green Initiative* |
| `attachments` | `id`, `attachable_type`, `attachable_id`, `doc_slot` (`receipt`/`krs`/`khs`/`transcript`/`uktbill`/`photo`/`certificate`/`proof_submit`), `file_path`, `mime_type`, `size_bytes`, `caption`, `has_sobi_attribute` | *Polymorphic* table agar tidak ada duplikasi file dan mendukung Explorer View |
| `reports` | `id`, `profile_id`, `report_type`, `year`, `month`, `semester_no`, `status` (`draft`/`ready`/`submitted`), `narrative_json`, `snapshot_json`, `submitted_at`, `submission_notes` | Menyimpan draf, narasi custom, & snapshot beku |

---

## 6. Rekomendasi Tech Stack & Strategi Deployment

* **Backend & Frontend:** Laravel 13 + Tailwind CSS + Blade/Livewire atau Alpine.js (SQLite untuk dev cepat / MySQL untuk produksi).
* **Ekspor Dokumen (Fase 3):** `barryvdh/laravel-dompdf` + `setasign/fpdi`, `maatwebsite/excel`, `ZipArchive`, `intervention/image`.
* **Keamanan File Privat:** Semua unggahan disimpan di `storage/app/private/` dan diakses melalui route terautentikasi / *signed URL*.

---

## 7. Tahapan Build Plan (Milestone Implementasi)

1. **Fase 1 - Pondasi & Keuangan:** Setup auth, profil identitas, migrasi seluruh tabel inti (atau inti + keuangan), seeder kategori & profil awal, modul `funding_disbursements` + *auto-envelope* bulanan, modul `transactions` + upload struk privat (PDF/Image) + preview, dan halaman Dashboard saldo *real-time*.
2. **Fase 2 - Akademik, Aktivitas & Arsip:** Modul `academic_records` (KRS/KHS/IPK), modul `activities` (Organisasi/Prestasi/CCB/*Green Initiative*) dengan flag atribut Sobat Bumi, dan halaman Explorer dokumen terpusat.
3. **Fase 3 - Report Engine & Polish:** Pre-flight checklist, editor narasi, ekspor PDF gabungan (+ lampiran PDF/gambar), Excel, *copy-text*, Bundle ZIP, serta fitur *snapshot freeze* dan pengujian backup.