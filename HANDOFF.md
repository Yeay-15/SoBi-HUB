# HANDOFF.md - SoBiHub

> File ini adalah catatan hidup (*living document*) untuk menjaga konteks antar-sesi AI coding assistant. **Selalu perbarui file ini setiap selesai satu fase atau perubahan besar.**

* **Proyek:** SoBiHub (sebelumnya "SoBiTrack") - Dashboard Keuangan, Aktivitas & Laporan Beasiswa Pertamina Sobat Bumi
* **Status Saat Ini:** 🟢 Fase 1, 2, 3a, 3b-1 (PDF + Excel), 3b-2a (Log Aktivitas + Backup penuh) dan 3b-2b-1 (grafik dashboard) terverifikasi: **69 test lulus / 0 gagal (360 asersi), 20 Des 2026**. Fase 3b-2b-2 (kompresi gambar + Impor CSV) terverifikasi: **90 test lulus / 0 gagal (471 asersi), 21 Des 2026**. Fase 3b-3 (pulihkan dari backup) terverifikasi: **101 test lulus / 0 gagal (562 asersi), 19 Des 2026**. Fase 3b-4 (log ekspor laporan + login/logout) terverifikasi: **106 test lulus / 0 gagal (589 asersi), 19 Des 2026**. Fase 3b-5 (pembersih file yatim) terverifikasi: **111 test lulus / 0 gagal (612 asersi), 19 Des 2026**. Fase 3b-6 (kompres ulang lampiran lama) dan 3b-7 (log Pengaturan profil & override alokasi) terverifikasi bersama: **122 test lulus / 0 gagal (670 asersi), 19 Des 2026**. Fase 3b-8 (thumbnail & paginasi Explorer) + perbaikan limiter terverifikasi: **127 test lulus / 0 gagal (700 asersi), 19 Des 2026**. Fase 3b-9 s.d. 3b-12 (widget dashboard, pencarian Arsip, pengingat semester, `sobihub:doctor`) terverifikasi: **145 test lulus / 0 gagal (790 asersi), 19 Des 2026**. Tersisa: uji manual UI/CLI di browser/HP dan terminal (A6–A12) serta langkah pra-produksi (lihat bagian Pra-produksi).
* **Terakhir Diperbarui:** 19 Desember 2026 (3b-8 terverifikasi: 127 test lulus / 700 asersi; 3b-9 terverifikasi: 131 test / 719 asersi; 3b-10 terverifikasi: 135 test / 746 asersi; 3b-11 dan 3b-12 terverifikasi: 145 test / 790 asersi)
* **Referensi Utama:** `PRD.md`
* **Runtime:** PHP 8.3, Laravel (versi di repo), SQLite (dev) / MySQL (prod)

---

## 1. Status per Fase

| Fase | Ruang Lingkup | Status |
| :--- | :--- | :--- |
| **Fase 1** | Pondasi, Auth, Profil, Dana Masuk (*Auto-Envelope*), Pengeluaran + Receipt Vault Privat, Dashboard Saldo *Dual-Pocket* | 🟢 Selesai & terverifikasi (lihat §2); tinggal uji manual UI di browser/HP |
| **Fase 2** | Akademik (KRS/KHS/IPK), Aktivitas & *Green Initiative*, Explorer Arsip Dokumen, Pengaturan Profil | 🟢 Selesai & terverifikasi (37 test lulus); tinggal uji manual UI |
| **Fase 3a** | Laporan: pemilih periode/tipe, Pre-Flight Checklist, Editor Narasi, Teks Siap Salin, ZIP (+CSV), status Draft→Siap→Dilaporkan + snapshot beku, hitung mundur di dashboard | 🟢 Selesai & terverifikasi (50 test) |
| **Fase 3b-1** | PDF (dompdf + fpdi untuk gabung lampiran) dan Excel `.xlsx` (phpspreadsheet) | 🟢 Selesai & terverifikasi (64 test lulus bersama 3b-2a); tinggal uji manual PDF/Excel |
| **Fase 3b-2a** | Log Aktivitas (`audit_logs`, halaman `/log`) + Backup penuh (ZIP data JSON + lampiran, tombol di Pengaturan) | 🟢 Selesai & terverifikasi (64 test lulus); tinggal uji manual `/log` & backup |
| **Fase 3b-2b-1** | Grafik dashboard: tren plafon vs realisasi 6 bulan (Biaya Hidup) + pengeluaran bulan ini per kategori (HTML/CSS murni, tanpa library JS) | 🟢 Selesai & terverifikasi (69 test lulus); tinggal uji tampilan di browser/HP |
| **Fase 3b-2b-2** | Kompresi gambar server-side (`intervention/image`), Impor CSV pengeluaran (pratinjau → konfirmasi) | 🟢 Selesai & terverifikasi (90 test lulus); tinggal uji manual UI |
| **Fase 3b-3** | Pulihkan dari backup (Pengaturan → unggah ZIP → pratinjau → ketik `PULIHKAN`) | 🟢 Selesai & terverifikasi (101 test lulus); tinggal uji manual UI (lihat A4) |
| **Fase 3b-4** | Log aktivitas: unduhan ekspor laporan (PDF/Excel/ZIP) dan masuk/keluar | 🟢 Selesai & terverifikasi (106 test lulus); tinggal uji manual UI (lihat A5) |
| **Fase 3b-5** | Perintah `sobihub:orphans`: laporan/hapus file lampiran yatim di disk; melaporkan baris tanpa file dan baris tanpa induk | 🟢 Selesai & terverifikasi (111 test lulus); tinggal uji manual perintahnya (lihat A6) |
| **Fase 3b-6** | Perintah `sobihub:recompress`: kompres ulang lampiran gambar lama (simulasi dulu, `--apply` untuk menerapkan) | 🟢 Selesai & terverifikasi (122 test lulus bersama 3b-7); tinggal uji manual perintahnya (lihat A7) |
| **Fase 3b-7** | Log aktivitas: perubahan Pengaturan profil (nilai lama → baru) dan override/reset alokasi bulanan | 🟢 Selesai & terverifikasi (122 test lulus); tinggal uji manual (lihat A8) |
| **Fase 3b-8** | Thumbnail (`attachments.thumb`, `ThumbnailService`) & paginasi Explorer Arsip (24/halaman) | 🟢 Selesai & terverifikasi (127 test lulus bersama perbaikan limiter); tinggal uji manual grid di HP |
| **Fase 3b-9** | Widget **Akademik** (semester terbaru, IPK/IPS/SKS, status vs ambang) & **Kegiatan** (bulan ini, Green Initiative, 3 terbaru) di dashboard - `DashboardProgressService` | 🟢 Selesai & terverifikasi (131 test lulus / 719 asersi, 19 Des 2026); tinggal uji manual dashboard |
| **Fase 3b-10** | Pencarian global di Explorer Arsip (`?q=`, 2–100 karakter): nama file, keterangan, sumber data, jenis dokumen; hasil datar + paginasi + Daftar/Thumbnail | 🟢 Selesai & terverifikasi (135 test lulus / 746 asersi, 19 Des 2026); tinggal uji manual |
| **Fase 3b-11** | Dashboard: pengingat pergantian semester (bulan laporan = Feb/Sep → semester, penandaan, KRS & KHS) + petunjuk bila status kuliah profil ≠ status semester terbaru (tanpa sinkron otomatis) | 🟢 Selesai & terverifikasi (145 test lulus / 790 asersi, 19 Des 2026); tinggal uji manual |
| **Fase 3b-12** | Perintah `sobihub:doctor`: cek kesiapan lingkungan (APP_KEY/DEBUG, CACHE_STORE, DB & migrasi, ekstensi gd/zip/mbstring/fileinfo, paket ekspor, batas unggah, disk privat, build Vite, kredensial seed). Beberapa cek jadi `fail` hanya di produksi | 🟢 Selesai & terverifikasi (145 test lulus); `sobihub:doctor` sudah dijalankan di lokal (14 baik / 4 peringatan / 0 gagal) |
| **Redesain UI** | Tampilan mengikuti portal Beasiswa Pertamina (Sobat Bumi): sidebar + top bar, hero dashboard, palet `brand-*` biru + aksen hijau, slate kebiruan, font Plus Jakarta Sans, tombol primer 3D, kartu lembut. Hanya Blade/CSS, tanpa perubahan logika | 🟡 Ditulis di sandbox; belum dilihat di browser (jalankan `npm run build`, cek tiap halaman) |
| **Dashboard v2** | Semua emoji di UI diganti ikon SVG (`<x-icon>` di `resources/views/components/icon.blade.php`; `ArchiveFolder::icon()` kini mengembalikan nama ikon). Dashboard: kartu angka beraksen ikon, grafik Laju Pengeluaran (kumulatif harian vs laju ideal & plafon, proyeksi akhir bulan), donat per kategori, tren IPK/IPS vs ambang. Data baru di `DashboardChartService` (`pace`, `gpa`); tanpa migrasi | 🟡 Ditulis di sandbox; 4 test baru di `DashboardChartTest`, belum dijalankan |\n| **Berikutnya (opsional)** | Belum ada antrean; ide: pembersihan log lama, jadwal `sobihub:orphans`, uji manual A6–A12 | ⬜ |

---

## 2. Sudah Diimplementasikan

**Verifikasi:** kode ditulis di sandbox tanpa Packagist, lalu dijalankan pemilik produk di lingkungan Laravel sendiri (podman compose). Hasilnya ada di bagian *Hasil Verifikasi Terakhir* di bawah.

* **Database & Migrations** (`database/migrations/`):
  `2026_12_18_000001_create_profiles_table`, `…000002_create_funding_disbursements_table`, `…000003_create_monthly_allocations_table`, `…000004_create_expense_categories_table`, `…000005_create_transactions_table`, `…000006_create_attachments_table`. Semua nominal `decimal(15, 2)`.
* **Models** (`app/Models/`): `Profile`, `FundingDisbursement`, `MonthlyAllocation`, `ExpenseCategory`, `Transaction` (+ `scopeFilter`), `Attachment` (polymorphic). **Enums** (`app/Enums/`): `Pocket`, `ReceiptStatus`, `PaymentMethod`, `DocSlot`.
* **Seeders:** `ExpenseCategorySeeder` (8 kategori baku PRD; "UKT / SPP" ber-pocket `ukt`, sisanya `living`), `ProfileSeeder` (user + profil Gilang Akbar Hadikosyah, NIM 240170133, angkatan 2024, `gpa_threshold` 3.00, `report_due_day` 5), `DatabaseSeeder`.
* **Services** (`app/Services/`):
  * `FundingAllocationService` - `sync()` (generate/regenerate envelope, pembulatan di bulan bebas terakhir), `override()`, `reset()`, `difference()`.
  * `TransactionService` - create/update/delete, `syncReceiptStatus()`, `findDuplicate()`.
  * `AttachmentService` - simpan ke disk `local` (`storage/app/private/attachments/…`), nama UUID, `inTransaction()` yang membersihkan file bila DB rollback.
  * `BalanceSummaryService` - 4 kartu saldo, runway, pending, plafon + carry-over opsional.
  * Helper: `app/Support/Money.php` (aritmetika sen/integer, `split`, `rupiah`).
* **Form Requests** (`app/Http/Requests/`): `LoginRequest`, `FundingDisbursementRequest`, `MonthlyAllocationRequest`, `TransactionRequest` (MIME `pdf/jpg/png/webp`, maks 5 MB/file, maks 10 file; kategori harus cocok dengan pos).
* **Controllers & Routes** (`routes/web.php`):

  | Route | Keterangan |
  | :--- | :--- |
  | `GET/POST /login`, `POST /logout` | Auth sesi sederhana (throttle 6/menit) |
  | `GET /` (`dashboard`) | Dashboard ringkasan |
  | `resource /funding` (param `disbursement`) | CRUD Dana Masuk; `show` menampilkan envelope + edit manual |
  | `PATCH /allocations/{allocation}`, `DELETE /allocations/{allocation}/override` | Override nominal / reset ke otomatis |
  | `resource /transactions` (tanpa `show`) | CRUD Pengeluaran + filter + upload |
  | `GET /attachments/{id}` (inline), `/download`, `DELETE` | Satu-satunya pintu ke file privat (middleware `auth`, scoped per profil) |

* **Views** (`resources/views/`): `layouts/app` (nav mobile-first + lightbox Alpine untuk gambar/PDF), `auth/login`, `dashboard`, `funding/*`, `transactions/*`, `partials/attachments`. `resources/js/app.js` memuat Alpine.
* **Tests** (`tests/Feature/`, trait `tests/Concerns/CreatesAwardee.php`): `FundingAllocationTest` (12 envelope + presisi, tanpa envelope utk ukt/program, override bertahan saat resync, isolasi antar-user), `BalanceSummaryTest` (dual-pocket, carry-over on/off, dashboard kosong), `AttachmentAccessTest` (guest ditolak, user lain 404, preview inline, upload privat + UUID + status otomatis, MIME ditolak, peringatan duplikat).
* **Fase 2 - ditambahkan (belum dijalankan, hanya `php -l`):**
  * **Migrations:** `2026_12_18_000007_create_academic_records_table` (unik `profile_id`+`semester_no`), `…000008_create_activities_table`.
  * **Models/Enums:** `AcademicRecord` (`gpaStatus()`, `periodDate()`), `Activity`; enum `AcademicStatus`, `GpaStatus`, `ActivityType`, `ActivityRole`, `ProgressStatus`, `ArchiveFolder`; `DocSlot` kini punya `label()`, `folder()`, `academicSlots()`. `Profile` + relasi `academicRecords()`/`activities()`.
  * **Services:** `ArchiveService` (indeks virtual di atas `attachments`); `AttachmentService` ditambah `storeOne()` (caption + flag atribut) dan `destroyOwner()`.
  * **Controllers/Requests:** `AcademicRecordController` (+`AcademicRecordRequest`), `ActivityController` (+`ActivityRequest`), `ArchiveController`, `ProfileSettingsController` (+`ProfileSettingsRequest`), `AttachmentController::update` (+`AttachmentMetaRequest`).
  * **Routes baru:** `resource /academic` (param `record`, tanpa show), `resource /activities` (tanpa show), `GET /archive` (query: `year`, `month`, `folder`, `view=list|grid`), `GET|PUT /settings`, `PATCH /attachments/{id}` (caption & flag Sobat Bumi).
  * **Views baru:** `academic/*`, `activities/*`, `archive/index`, `settings/edit`; `partials/attachments` mendukung edit caption/flag (`$meta`); nav layout diperluas.
  * **Perbaikan bug Fase 1:** daftar lampiran (berisi form Hapus) sebelumnya dirender **di dalam** `<form>` halaman edit Dana Masuk & Pengeluaran - form bersarang tidak valid di HTML sehingga tombol "Hapus lampiran" berisiko mengirim form utama. Kini daftar lampiran dirender di luar form (`funding/edit`, `transactions/edit`). Ada test regresi (`PagesSmokeTest`).
  * **Tests baru:** `AcademicRecordTest` (6), `ActivityTest` (5), `ArchiveTest` (4), `SettingsTest` (3), `PagesSmokeTest` (2: semua halaman 200 + tanpa `<form>` bersarang).
* **Fase 3a - ditambahkan (belum dijalankan):**
  * **Migration:** `2026_12_19_000009_create_reports_table`. **Model/Enum:** `Report` (`periodStart/End/Label`, `isLocked`), `ReportType`, `ReportStatus`; `Profile::reports()`.
  * **Services:** `ReportDataService` (data periode → array JSON-safe), `ReadinessChecklistService` (item `ok|warn|fail|na`; hanya `fail` memblokir), `ReportNarrativeService` (draf otomatis + suntingan), `ReportExportService` (teks siap salin, 4 CSV, ZIP via `ZipArchive`), `ReportDeadlineService` (hitung mundur dashboard).
  * **Controller/Routes:** `ReportController` - `resource /reports` (index, store, show, update=simpan narasi, destroy), `DELETE /reports/{report}/narrative` (reset draf), `POST /reports/{report}/status`, `GET /reports/{report}/zip`. Menu **Laporan** di nav; kartu tenggat di dashboard.
  * **Views:** `reports/index`, `reports/show` (checklist, pratinjau, editor narasi, teks salin, aksi status; form terpisah, tidak bersarang - D-25).
  * **Tests baru:** `ReportTest` (12): validasi & anti-duplikat, batas periode, render show, struk pending/kegiatan kosong/saldo minus memblokir, KRS/KHS semesteran, narasi tidak mengubah sumber, snapshot beku + terkunci, isolasi user (404), teks & CSV, ZIP (skip bila tanpa ext-zip), tenggat.
* **Fase 3b-1 - ditambahkan (belum dijalankan):** `ReportPdfService` (dompdf; foto kegiatan di-downscale ≤900 px bila GD ada; opsi `?attachments=1` menyisipkan gambar struk/KRS sebagai halaman lampiran dan menggabung lampiran PDF via FPDI - PDF yang tak terbaca parser gratis FPDI dilewati dan dicatat di halaman akhir), `ReportXlsxService` (4 tab; teks selalu string agar `=...` tidak jadi formula), view `reports/pdf`, route `reports.pdf` & `reports.xlsx`, tombol di `reports/show`, `ReportExportTest` (4; PDF/xlsx di-skip bila paket belum ada). **Instal:** `podman compose exec app composer require barryvdh/laravel-dompdf setasign/fpdf setasign/fpdi phpoffice/phpspreadsheet` (`setasign/fpdf` wajib: FPDI tidak membawa kelas dasar FPDF; tanpanya `class_exists(Fpdi)` melempar Error - sudah dijaga di `mergeAvailable()`) (phpspreadsheet butuh ext-gd, zip, xml, mbstring di image).
* **Fase 3b-2a - ditambahkan (belum dijalankan):**
  * **Migration:** `2026_12_20_000010_create_audit_logs_table`. **Model:** `AuditLog` (sengaja bukan `Activity`, itu = Kegiatan), trait `App\Models\Concerns\Audited` (created/updated/deleted otomatis via event model) dipasang di `Transaction`, `FundingDisbursement`, `Activity`, `AcademicRecord`, `Attachment` (hanya created/deleted), `Report` (isi `narrative_json`/`snapshot_json` tidak disalin ke log).
  * **Log:** `AuditLogController` + `audit/index` (filter data & kejadian, paginasi 25), route `GET /log` (`audit.index`), tautan dari halaman Pengaturan.
  * **Backup:** `BackupService` (ZIP: `manifest.json`, `data/<tabel>.json`, `files/<path>`, `checksums.sha256`, `BACA-SAYA.txt`), `BackupController`, route `POST /backup` (`backup.download`, throttle 3/menit), tombol di `settings/edit`. Kejadian backup dicatat di log.
  * **Tests baru:** `AuditLogTest` (5), `BackupTest` (4; di-skip bila tanpa ext-zip); `PagesSmokeTest` ditambah halaman `/log`.
* **Fase 3b-2b-1 - ditambahkan (belum dijalankan):** `DashboardChartService` (tren `MONTHS`=6 bulan plafon vs realisasi pos Biaya Hidup dengan status hemat/waspada/overbudget memakai `BalanceSummaryService::WARNING_RATIO`; pengeluaran bulan berjalan per kategori, semua pos, terbesar dulu), `DashboardController` meneruskan `charts`, dua kartu baru di `dashboard.blade.php` (batang CSS + tabel `sr-only` untuk pembaca layar). **Tests baru:** `DashboardChartTest` (5).
* **Fase 3b-2b-2 - ditambahkan (terverifikasi, lihat hasil di bawah):**
  * **Kompresi gambar:** `config/sobihub.php` (`image.enabled|max_edge=2000|quality=82`, env `SOBIHUB_IMAGE_COMPRESS|MAX_EDGE|QUALITY`), `ImageCompressor` (intervention/image 4.x, driver GD: `decodePath` → `orient` → `scaleDown` → encode, format dipertahankan), dipanggil dari `AttachmentService::storeOne()` (jadi berlaku untuk struk, bukti dana, foto/sertifikat kegiatan, KRS/KHS). `AttachmentService` kini menerima `ImageCompressor` lewat konstruktor.
  * **Impor CSV:** `TransactionCsvImportService` (parse + validasi per baris, deteksi duplikat, `commit()` lewat `TransactionService::create()`), `TransactionImportController`, `TransactionImportRequest`, view `transactions/import` & `import-preview`, tombol "Impor CSV" di daftar pengeluaran. Routes: `GET /transactions/import` (`transactions.import`), `GET …/template`, `POST …/preview` (throttle 20/mnt), `POST /transactions/import` (`transactions.import.store`, throttle 10/mnt). `AuditLog` ditambah event `import` dan `AuditLog::withoutRecording()`.
  * **Tests baru:** `ImageCompressionTest` (8; skip bila tanpa GD/intervention, WebP skip bila GD tanpa WebP), `TransactionCsvImportTest` (13); `PagesSmokeTest` ditambah halaman impor.
  * **Verifikasi yang sudah dilakukan di sandbox (tanpa Laravel):** `php -l` semua file; pipeline intervention/image 4.4.3 + GD dijalankan nyata untuk JPG/PNG/WebP (3000×2000 → 2000×1333); 46 pengecekan mandiri pada parser (format nominal/tanggal, delimiter `;`/`,`, BOM, Windows-1252, baris kosong, pemetaan header, galat per baris).
* **Fase 3b-3 - ditambahkan (terverifikasi, lihat hasil di bawah):** `BackupRestoreService` (`inspect()` = validasi penuh tanpa mengubah apa pun; `restore()` = tulis file baru → satu transaksi DB → hapus file lama), `BackupRestoreException`, `BackupRestoreController` (`POST /settings/restore/preview` throttle 6/mnt, `POST /settings/restore` throttle 10/mnt), view `settings/restore-preview`, form unggah di `settings/edit`, event log `restore`, config `sobihub.restore.*`. **Tests baru:** `BackupRestoreTest` (11). **Terverifikasi di sandbox tanpa Laravel:** `php -l` + 21 pengecekan mandiri atas pembacaan ZIP, checksum, dan penolakan input berbahaya (tipe pemilik, path, ekstensi, mime, slot, id ganda, referensi yatim).
* **Fase 3b-4 - ditambahkan (terverifikasi, lihat hasil di bawah):** `AuditLog::EVENTS` + `export`/`login`/`logout`. `ReportController` mencatat event `export` (subjek = laporan; detail `Format` = PDF/Excel/ZIP, PDF juga `Dengan lampiran`) lewat `logExport()`, hanya setelah file berhasil dibuat; unduhan yang ditolak (404/paket belum terpasang) tidak tercatat. `Auth\LoginController` mencatat `login` (setelah `Auth::attempt` sukses) dan `logout` (sebelum sesi dihapus), detail `IP`; akun tanpa profil dan login gagal tidak dicatat. **Tests baru:** `AuditExportLoginTest` (5; ZIP di-skip bila tanpa ext-zip, PDF/Excel dicek hanya bila paketnya ada). Tanpa migrasi baru.
* **Fase 3b-5 - ditambahkan (terverifikasi, lihat hasil di bawah):** `OrphanFileService` (`scan($minAgeMinutes)` membaca saja: file di `attachments/` tanpa baris `attachments.file_path` dan cukup tua, jumlah yang dilewati karena baru, baris tanpa file fisik, baris yang induk polymorphic-nya hilang/kelasnya tak dikenal; `deleteFiles()` menolak jalur di luar `attachments/` atau berisi `..`), command `sobihub:orphans {--delete} {--min-age=60}` (`app/Console/Commands/ReportOrphanFiles.php`; terdaftar otomatis; tanpa `--delete` hanya melaporkan; hasil hapus dicatat ke log aplikasi, bukan `audit_logs`, karena file yatim tak punya profil). Tanpa migrasi, tanpa perubahan file lama. **Tests baru:** `OrphanFilesTest` (5).
* **Fase 3b-6 - ditambahkan (terverifikasi, lihat hasil di bawah):** `AttachmentRecompressor` (memakai `ImageCompressor` yang sama dengan unggahan baru; hanya lampiran bermime JPG/PNG/WebP yang file fisiknya ada; file dihemat ≥ `--min-saving` persen saja yang diolah; id baris, jalur file, nama asli, dan mime tidak berubah, hanya isi file dan `size_bytes`; urutan aman: tulis `*.recompress-tmp` → update `size_bytes` (query builder) → `move` menimpa file asli, gagal ⇒ `size_bytes` dikembalikan dan file sementara dihapus), command `sobihub:recompress {--apply} {--min-saving=10} {--limit=0}` (`app/Console/Commands/RecompressAttachments.php`; tanpa `--apply` hanya simulasi, daftar maks. 50 baris). Event log baru `recompress` (`AuditLog::EVENTS`, satu entri per profil: jumlah gambar & hemat). Tanpa migrasi. **Tests baru:** `RecompressAttachmentsTest` (6; skip bila tanpa GD/intervention).
* **Fase 3b-7 - ditambahkan (terverifikasi, lihat hasil di bawah):** `Profile` memakai trait `Audited` (hanya event `updated`; pembuatan profil tidak dicatat; accessor `profile_id` = id sendiri agar log terkelompok per profil), kunci subjek baru `profile` ("Pengaturan") dan label kolom profil di `AuditLog::FIELDS`. `FundingAllocationService::override()`/`reset()` mencatat event baru `override`/`reset` pada **pencairan induknya** (`subject_type=funding`), label `Alokasi <Bulan Tahun> - <label pencairan>`, detail `allocated_amount` lama → baru (untuk reset, nominal baru dibaca ulang karena `sync()` membuat ulang barisnya). Tanpa migrasi. **Tests baru:** `AuditSettingsAllocationTest` (5).
* **Hasil Fase 3b-6 + 3b-7 (19 Des 2026):** ✅ `php artisan test`: **122 lulus / 0 gagal (670 asersi)** pada run pertama, termasuk `RecompressAttachmentsTest` (6) dan `AuditSettingsAllocationTest` (5). Tanpa migrasi baru.
* **Hasil Fase 3b-5 (19 Des 2026):** run pertama gagal total sebelum satu test pun jalan: *Fatal error: Access level to `OrphanFilesTest::put()` must be public* - helper privat `put()` bentrok dengan `put()` HTTP bawaan `TestCase` (helper `attach()` ikut diganti nama jaga-jaga: `putFile()`/`attachTo()`). Pelajaran: **jangan beri helper test nama `get/post/put/patch/delete/call/json/seed/actingAs/...`**. Run ulang: ✅ **111 lulus / 0 gagal (612 asersi)**, termasuk `OrphanFilesTest` (5). Tanpa migrasi baru.
* **Hasil Fase 3b-4 (19 Des 2026):** ✅ `php artisan test`: **106 lulus / 0 gagal (589 asersi)**, termasuk `AuditExportLoginTest` (5). Tanpa migrasi baru.
* **Hasil Fase 3b-3 (19 Des 2026):** run pertama 100 lulus / 1 gagal: `BackupRestoreTest > wrong confirmation word changes nothing` menerima 429, karena test memanggil `restore.store` tiga kali berturut-turut (dua kata salah + satu benar) sedangkan rute dibatasi `throttle:3,1`. Kode restore benar; perbaikan: limit rute dinaikkan ke `throttle:10,1` (salah ketik kata konfirmasi 3× dalam semenit itu wajar) dan `BackupRestoreTest::setUp()` memakai `withoutMiddleware(ThrottleRequests::class)`. Run ulang: ✅ **101 lulus / 0 gagal (562 asersi)**, termasuk `BackupRestoreTest` (11). Tanpa migrasi baru.
* **Hasil Fase 3b-2b-2 (21 Des 2026):** ✅ `php artisan test`: **90 lulus / 0 gagal (471 asersi)**, termasuk `ImageCompressionTest` (8) dan `TransactionCsvImportTest` (13). Tanpa migrasi baru.
* **Hasil Verifikasi Terakhir - Fase 1 (18 Des 2026, podman compose, PHP 8.3):**
  * `php artisan migrate:fresh --seed`: ✅ 9 migration (3 bawaan + 6 SoBiHub) dan 2 seeder (`ExpenseCategorySeeder`, `ProfileSeeder`) sukses.
  * `php artisan test`: ✅ 15 lulus / ❌ 1 gagal (69 asersi). Seluruh test SoBiHub lulus (`AttachmentAccessTest` 6, `BalanceSummaryTest` 3, `FundingAllocationTest` 5). Satu-satunya kegagalan: `Tests\Feature\ExampleTest` bawaan skeleton, yang mengharapkan `GET /` = 200 padahal kini tamu dialihkan (302) ke login.
  * Perbaikan: `tests/Feature/ExampleTest.php` diganti dengan dua test (tamu di-redirect ke `login`; halaman login `200`). **Belum dijalankan ulang.**
  * **Hasil Fase 2 (19 Des 2026):** ✅ `php artisan migrate` (migration 000007 & 000008) sukses; `php artisan test`: **37 lulus / 0 gagal (180 asersi)**, termasuk `ExampleTest` pengganti (2 test) dan `PagesSmokeTest`.
  * **Hasil Fase 3a (19 Des 2026):** ✅ `migrate` (000009) sukses; `php artisan test`: **50 lulus / 0 gagal (260 asersi)**, termasuk `ReportTest` (13) dan test ZIP (ext-zip tersedia).
  * **Hasil Fase 3b-1 + 3b-2a (20 Des 2026):** ✅ `migrate` (000010) sukses; `php artisan test`: **64 lulus / 0 gagal (330 asersi)**, tanpa test yang di-skip (ext-zip tersedia; paket PDF/xlsx terpasang sehingga `ReportExportTest` ikut berjalan).
  * **Hasil Fase 3b-2b-1 (grafik dashboard, 20 Des 2026):** run pertama 68 lulus / 1 gagal (ekspektasi test memakai `Agu`, padahal locale `id` Carbon menyingkat Agustus `Agt`; kode benar, test diperbaiki). Run ulang: ✅ **69 lulus / 0 gagal (360 asersi)**, termasuk `DashboardChartTest` (5).

---

## 3. Keputusan Arsitektur & Produk (ADR Ringkas)

| ID | Keputusan | Alasan | Dampak Teknis |
| :--- | :--- | :--- | :--- |
| **D-01** | **Skema Keuangan *Dual-Pocket*** | Dana UKT/SPP tidak boleh tercampur dengan Biaya Hidup harian. | Kolom `pocket` (`ukt`/`living`/`program`) di `funding_disbursements`; (`ukt`/`living`) di `transactions`. |
| **D-02** | **Dana Cair Tahunan → *Virtual Envelope* Bulanan** | Pencairan lump-sum, laporan bulanan. | `monthly_allocations` dibuat `FundingAllocationService` di dalam `DB::transaction`. |
| **D-03** | **Presisi `decimal(15, 2)`** | Hindari bug floating-point. | Semua kolom uang `decimal(15,2)`; model memakai cast `decimal:2` (string). |
| **D-04** | **File privat `storage/app/private/`** | Dokumen sensitif. | Disk `local`, UUID, diakses lewat `AttachmentController` ber-`auth`. Tidak ada symlink/`public/storage`. |
| **D-05** | **Single Storage Reference (polymorphic `attachments`)** | Hindari duplikasi untuk Explorer Fase 2. | Semua modul merujuk `attachments`. |
| **D-06** | **Status Bukti Cerdas** | Pengeluaran kecil sering tanpa struk. | Upload ⇒ `attached`; semua file dihapus ⇒ `pending`; `self_declared` dipertahankan bila tanpa file. |
| **D-07** | **Single-user, siap multi-user** | Fokus delivery cepat. | Semua tabel inti punya `profile_id`; semua query di-scope ke profil login. |
| **D-08** | **Nama aplikasi: SoBiHub** (menggantikan SoBiTrack) | Permintaan pemilik produk 18 Des 2026. | `PRD.md` & `HANDOFF.md` diganti; set `APP_NAME=SoBiHub` di `.env`. |
| **D-09** | **Bukti Dana Masuk lewat `attachments` (slot `funding_proof`), bukan kolom `receipt_path`** | Konsisten dengan D-05. | Kolom `receipt_path` di PRD §5 sengaja **tidak dibuat**. Kolom tambahan: `funding_disbursements.destination_account`, `attachments.profile_id` & `original_name`, `profiles.faculty/korwil_name/carry_over_enabled`. |
| **D-10** | **Aritmetika uang dalam sen (integer)** via `App\Support\Money` | `SUM()` SQLite mengembalikan float; hindari drift. | Service tidak pernah menjumlah float; output service berupa string `"x.xx"`. |
| **D-11** | **Envelope dimulai dari bulan `received_at`; override dipertahankan saat resync** | PRD: cair Des 2026 ⇒ Des 2026–Nov 2027. | Resync menghapus baris non-override, membagi sisa (`total − Σ override`, minimal 0) ke bulan bebas; sisa sen di bulan bebas terakhir. Override di luar cakupan baru dihapus. Selisih total envelope vs nominal ditampilkan sebagai peringatan, tidak memblokir. |
| **D-12** | **Carry-over dihitung dinamis** (`profiles.carry_over_enabled`) | Menghindari data turunan yang bisa basi. | Σ (alokasi − realisasi living) bulan-bulan sebelumnya. Kolom `monthly_allocations.carry_over_amount` ada sesuai PRD tetapi **belum dipakai**. |
| **D-13** | **Kategori terikat pos** | Skema PRD: `expense_categories.pocket`. | `TransactionRequest` menolak kategori yang tidak sesuai pos; form memfilter dropdown via Alpine. Pos `program` belum bisa dipakai untuk pengeluaran. |
| **D-14** | **Duplikat = simpan dulu, lalu peringatkan** | Memblokir akan membuang file yang sudah dipilih user. | Flash `warning` + tautan ke transaksi yang mirip (tanggal & nominal sama). |
| **D-15** | **Auth sesi sederhana buatan sendiri; profil dicari via `profiles.user_id`** | Tidak bergantung pada starter kit dan tidak menyentuh `App\Models\User`. | `ResolvesProfile` trait. Jika nanti memasang Breeze/Fortify, route `login` harus tetap bernama `login`. |
| **D-16** | **Tanpa morph map** | Mengurangi file skeleton yang diubah. | `attachable_type` menyimpan FQCN; **jangan rename/pindah class model** tanpa migrasi data (atau pasang `Relation::enforceMorphMap` + migrasi). |
| **D-17** | **Akses data profil lain ⇒ 404** (bukan 403) | Tidak membocorkan keberadaan data. | `ResolvesProfile::authorizeOwner`. |
| **D-18** | **Alpine.js via npm** | Dipakai untuk lightbox & filter kategori. | `npm i alpinejs` (wajib, lihat §5). |
| **D-19** | **Status IPK: Aman ≥ ambang + 0,20; Waspada = ambang s.d. < ambang + 0,20; Di Bawah Standar < ambang** | PRD hanya menetapkan ambang (default 3,00, configurable) dan tiga label. | Margin 0,20 adalah konstanta `GpaStatus::WARNING_MARGIN` (belum bisa diatur di UI). Perbandingan dalam bilangan bulat ×100. |
| **D-20** | **Tanggal acuan semester untuk Arsip:** ganjil ⇒ 1 Sep (tahun awal), genap ⇒ 1 Feb (tahun akhir) | `academic_records` tidak punya kolom tanggal. | Ubah di `AcademicRecord::periodDate()` jika kalender kampus berbeda. |
| **D-21** | **Explorer Arsip = tampilan virtual di atas `attachments` (Tahun → Bulan → Folder)**, dihitung di PHP lewat `ArchiveService` | D-05: tanpa duplikasi file. Semester direpresentasikan bulan acuannya. | Memuat semua lampiran profil sekaligus - cukup untuk single-user; pindahkan ke query SQL/paginasi bila ribuan file atau multi-user. Lampiran yatim (induk terhapus) tidak ditampilkan. |
| **D-22** | **Folder diturunkan dari `doc_slot`** (`DocSlot::folder()`) | Sumber kebenaran tunggal. | receipt→Keuangan; krs/khs/transcript/uktbill→Akademik; photo/certificate→Kegiatan; funding_proof/proof_submit→SK & Resmi. |
| **D-23** | **Dokumentasi kegiatan per-file:** slot (`photo`/`certificate`), caption, dan flag `has_sobi_attribute` | Sesuai skema PRD (flag ada di `attachments`, bukan `activities`). | Form memakai baris dinamis `files[i]/slots[i]/captions[i]/sobi[i]`; caption & flag dapat diubah lewat `PATCH /attachments/{id}`. |
| **D-24** | **Dokumen akademik: 4 slot eksplisit** (`docs[krs|khs|transcript|uktbill][]`, maks 5 file/slot) | PRD Modul 2. | Unggah dilakukan di form semester; Explorer hanya menampilkan. |
| **D-25** | **Daftar lampiran selalu di luar `<form>` induk** | HTML tidak mengizinkan form bersarang (bug Fase 1). | Aturan untuk semua halaman edit berikutnya. |
| **D-26** | **Periode laporan:** bulanan = bulan kalender (`report_year/report_month` transaksi); semester ganjil = Sep(y)–Jan(y+1), genap = Feb(y+1)–Agu(y+1) (`year` = tahun mulai TA); tahunan = tahun kalender | Selaras dengan D-20 & filter periode transaksi. | Ubah di `Report::periodStart/periodEnd` bila kalender beasiswa berbeda. |
| **D-27** | **Bagian Akademik laporan:** semester yang `periodDate()` (D-20) jatuh di periode. Bulanan hanya yang `is_transition_month`; semesteran selalu wajib; tahunan opsional | Menghubungkan flag pergantian semester ke checklist. | Wajib KRS & KHS (transkrip/UKT tidak diwajibkan). Karena `periodDate` = 1 Sep/1 Feb, laporan bulanan Sep/Feb yang memicu. |
| **D-28** | **Checklist: `fail` memblokir Siap Submit** - identitas wajib kurang, saldo akhir periode minus, struk `pending`, 0 kegiatan, KRS/KHS hilang. `warn` tidak memblokir - fakultas/Korwil kosong, 0 transaksi, tanpa Green Initiative, tanpa foto beratribut | Pre-Flight yang tegas tapi tidak menyandera. | Saldo dihitung kumulatif (dana masuk s.d. akhir periode − pengeluaran s.d. periode itu). |
| **D-29** | **Narasi = draf otomatis + suntingan per laporan** (`narrative_json`, 4 bagian); suntingan menang atas draf; "Buat ulang draf" menghapus suntingan | PRD Modul 7: sunting tanpa mengubah data sumber. | Draf tidak ikut berubah setelah disunting sampai direset. |
| **D-30** | **Snapshot beku saat Dilaporkan** (`snapshot_json` = data + narasi). Setelah itu laporan terkunci (ubah narasi/hapus/ubah status ⇒ 403/ditolak); tampilan & ekspor memakai snapshot | PRD: JSON snapshot beku. | Snapshot menyimpan id lampiran; file fisik tetap dibaca dari disk privat (menghapus lampiran setelah dibekukan akan menghilangkannya dari ZIP). |
| **D-31** | **Ekspor Fase 3a tanpa composer:** teks salin, 4 CSV (pengganti tab Excel), ZIP (`00_Laporan.txt`, `00_*.csv`, `01_Struk/`, `02_Dokumentasi/`, `03_Akademik/`) | Sandbox tanpa Packagist/PHP. | ZIP butuh ext-zip di image `laravel-php83`; bila tidak ada, tombol diganti pesan. PDF/xlsx di Fase 3b. |
| **D-32** | **Log aktivitas lewat event model (trait `Audited`), bukan query massal** | Satu titik pencatatan; tidak perlu mengubah controller/service. | Operasi `->update()`/`->delete()` massal di query builder **tidak** tercatat (mis. hapus lampiran induk via `attachments()->delete()`; induknya yang tercatat). Kegagalan menulis log ditelan (`report($e)`), tidak menggagalkan operasi utama. |
| **D-33** | **Backup = JSON per tabel + file privat, tanpa tabel `users`, dibatasi satu profil** | Agnostik DB (SQLite dev/MySQL prod), terbaca manusia, tidak membocorkan hash kata sandi, selaras D-07. | Nominal desimal ditulis string `"x.xx"`; file yang hilang di disk dicatat di `manifest.json` (`files.missing`), tidak menggagalkan backup. Pemulihan: lihat D-40. |
| **D-34** | **`audit_logs.subject_type` menyimpan kunci pendek** (`transaction`, `funding`, `activity`, `academic`, `attachment`, `report`), bukan FQCN; `subject_label` = snapshot teks | Aman dari rename class (kontras D-16) dan tetap terbaca setelah data dihapus. | Model baru yang di-`Audited` perlu entri di `AuditLog::keyFor()` & `SUBJECTS`, kalau tidak kunci jatuh ke `snake_case(nama class)` dan tampil apa adanya. |
| **D-35** | **Dicatat vs diabaikan:** `Transaction.receipt_status` diabaikan (turunan lampiran, D-06); caption/atribut lampiran tidak dicatat; `narrative_json`/`snapshot_json` hanya dicatat "isi diubah" | Mengurangi derau & mencegah isi laporan tersalin ke log. | Atur per model lewat `auditIgnoredAttributes()`, `auditHiddenAttributes()`, `auditEvents()`. |
| **D-37** | **Kompresi gambar: format dipertahankan, hanya diperkecil (sisi terpanjang ≤ 2000 px), tanpa konversi format** | Mime/ekstensi, lightbox, dan penyisipan ke PDF laporan (GD `imagecreatefromstring`) tidak berubah; WebP belum tentu didukung GD di semua image. | File asli disimpan bila: bukan JPG/PNG/WebP, animasi, > 50 juta piksel, gagal diproses, atau hasil tidak lebih kecil **dan** tidak diperkecil. EXIF (termasuk GPS) hilang pada gambar yang diproses. Kegagalan kompresi tidak pernah menggagalkan unggahan. `attachments.size_bytes` = ukuran file tersimpan; ukuran asli tidak dicatat. |
| **D-38** | **Impor CSV dua langkah; baris valid pratinjau disimpan di cache 30 menit, kunci `tx-import:{profile_id}:{token}`, sekali pakai (`Cache::pull`)** | Tidak ada tabel baru; token profil lain = kedaluwarsa (tidak membocorkan); klik ganda tidak menggandakan data. | Butuh cache store yang persisten antar-request (file/database/redis; bukan `array` di produksi). Gagal simpan ⇒ transaksi DB rollback dan token dikembalikan. |
| **D-39** | **Impor tidak membawa lampiran; status bukti hanya `pending` (default) atau `self_declared`; duplikat = tanggal & nominal sama (DB atau baris lebih awal di file), dilewati kecuali dicentang; log = satu entri `import`** | Selaras D-06/D-14; mencegah ratusan baris log per impor (`AuditLog::withoutRecording`). | Baris impor tanpa struk memblokir "Siap Submit" sampai struk diunggah (D-28) - peringatan ditampilkan setelah impor. Metode bayar kosong ⇒ cash. Maks 500 baris/1 MB per file. |
| **D-40** | **Pemulihan = ganti seluruh data profil dengan isi backup, id baris dipertahankan, hanya untuk profil/NIM yang sama; `audit_logs` tidak dipulihkan** | Snapshot laporan "Dilaporkan" menyimpan id lampiran (D-30), jadi id tak boleh berubah; log adalah riwayat tambah-saja. | Ditolak bila: NIM backup ≠ profil login, ada id yang dipakai profil lain (pulihkan hanya ke server asal), checksum file tidak cocok, atau lampiran bertipe/berpath/ber-mime di luar daftar putih (pemilik hanya Transaction/FundingDisbursement/AcademicRecord/Activity; PDF/JPG/PNG/WebP). Tidak ada ekstraksi berdasarkan nama entri ZIP. Kategori dicocokkan lewat nama (yang belum ada dibuat). Kolom yang tak ada di skema sekarang dibuang. ZIP sementara di `storage/app/private/restore-tmp/{profil}/{token}.zip`, dibuang setelah dipakai/1 jam. Konfirmasi wajib mengetik `PULIHKAN`. Penghapusan memakai query builder (tidak memicu log per-baris, D-32). File lama yang tak ada di backup dihapus setelah DB sukses; file baru dibersihkan bila DB gagal. |
| **D-41** | **Log ekspor = satu entri per unduhan berhasil (PDF/Excel/ZIP); login & logout dicatat, login gagal tidak** | Jejak siapa mengambil dokumen laporan; login gagal sudah dibatasi throttle 6/menit dan akan membanjiri log (apalagi tanpa profil untuk email asing). | Teks siap salin & CSV (disalin di layar) tidak dicatat. Detail memakai kunci terbaca (`Format`, `IP`) karena view log menampilkan kunci apa adanya untuk detail non old/new. Alamat IP disimpan di `details`. |
| **D-42** | **File yatim: default hanya melaporkan; hapus butuh `--delete`; hanya file di `attachments/` yang tak dirujuk baris DB dan lebih tua dari `--min-age` (default 60 menit)** | File ditulis sebelum baris DB dibuat (unggahan, pemulihan), jadi file baru bisa tampak yatim padahal sedang diproses; menghapus data pribadi harus disengaja. | `restore-tmp/` punya pembersih sendiri (D-40) dan tidak disentuh. Baris tanpa file atau tanpa induk hanya **dilaporkan**, tidak diubah otomatis (menghapusnya lewat model akan memicu log/hapus file; keputusan manual). Tidak dijadwalkan otomatis. |
| **D-43** | **Kompres ulang lampiran lama: simulasi secara default, `--apply` eksplisit; hanya bila hemat ≥ 10% (`--min-saving`); id/jalur/mime tetap** | Kompresi lossy tak bisa dibatalkan dan membuang EXIF; ambang hemat mencegah *generation loss* bila perintah dijalankan berulang; id & jalur tetap karena snapshot laporan merujuk id lampiran (D-30) dan Arsip merujuk jalur. | PDF, animasi, gambar > 50 juta piksel, dan yang gagal diproses dilewati (aturan `ImageCompressor`, D-37). Tidak dijadwalkan otomatis. Unduh backup dulu. Berjalan dalam satu proses CLI (bukan request web), jadi aman dari batas waktu PHP web. |
| **D-44** | **Log Pengaturan lewat trait `Audited` pada `Profile` (hanya `updated`); override/reset alokasi dicatat eksplisit di service, bukan lewat event model `MonthlyAllocation`** | Pengaturan = satu baris, event model cukup. Alokasi: `sync()` membuat/menghapus belasan baris tiap kali Dana Masuk disimpan, jadi event model akan membanjiri log; yang bermakna hanya keputusan manual pengguna. | Perubahan Dana Masuk tetap tercatat lewat `FundingDisbursement`. Akibat `sync()` pada bulan lain tidak dicatat. Nilai lama dibaca dari kolom mentah, jadi pada SQLite bisa tampil `3` bukan `3.00`. |
| **D-45** | **Status kuliah profil tidak disinkronkan otomatis dengan status semester; pengingat pergantian semester hanya menampilkan petunjuk** | Status kuliah (mis. cuti dengan izin tertulis) adalah keputusan administratif yang tampil di laporan; menimpanya diam-diam berisiko. Bulan acuan semester = Feb/Sep (`periodDate`). | Pengingat memakai bulan laporan yang sedang disiapkan (`ReportDeadlineService`). Tidak ada perubahan data, tanpa migrasi. |
| **D-46** | **Rincian belanja (opsional) per pengeluaran: tabel `transaction_items`; bila ada rincian, `transactions.amount` = jumlah `line_total` (dihitung server, nominal dari form diabaikan); kategori item boleh kosong = ikut kategori transaksi** | Satu struk supermarket berisi banyak barang dan kategori; reviewer butuh rincian, grafik butuh kategori yang benar, tetapi bensin/parkir tetap cukup satu baris. `amount` tetap kolom utama sehingga semua total, saldo, dan filter lama tidak berubah. | Total baris dihitung dalam sen (`Money::lineTotal`, jumlah maks. 2 desimal, bulat setengah ke atas). Grafik kategori dashboard memecah per item (`COALESCE(item.category_id, tx.category_id)`); transaksi tanpa rincian dihitung utuh. Laporan: preview bisa dibuka per transaksi, PDF & teks salin selalu menampilkan item, CSV/Excel memakai kolom terpisah (Jumlah/Harga/Subtotal Item) agar SUM kolom Nominal tidak dobel; Excel memberi item grup outline (+/-). Snapshot laporan lama tidak punya kunci `items` (baca dengan `?? []`). Backup: `data/transaction_items.json` (format_version tetap 1, tabel opsional saat pemulihan sehingga backup lama tetap bisa dipulihkan). Perubahan rincian yang tidak mengubah nominal dicatat ke log sebagai `rincian`. Impor CSV tidak mengisi rincian. |
| **D-36** | **Grafik dashboard = HTML/CSS murni dihitung server-side** (tanpa Chart.js/JS) | Tidak menambah dependensi/build; konsisten dengan angka sen (D-10); tahan jika Vite/Alpine bermasalah. | Tinggi batang = persen integer dari nilai terbesar (minimal 3% bila > 0). Kategori mencakup semua pos pada bulan laporan berjalan (`report_year/report_month`), tren hanya pos Biaya Hidup. Ganti ke library grafik bila nanti perlu interaksi. |

---

## 4. Known Issues / Catatan Teknis

* ✅ Asumsi skeleton (factory `User`, cast `hashed`, disk `local`) terbukti cocok: seeder dan seluruh test SoBiHub lulus.
* ⚠️ Test **view** memakai `withoutVite()`, jadi belum membuktikan `npm run build`/Vite dan Alpine terpasang benar - cek manual.
* **Kredensial seed default** `gilang@sobihub.test` / `password` - wajib diganti lewat `SOBIHUB_EMAIL`/`SOBIHUB_PASSWORD` di `.env` sebelum dipakai nyata.
* **UI belum diuji di browser/HP**: lightbox PDF (iframe), dropdown kategori dinamis (`x-effect`), dan layout mobile belum dilihat langsung.
* Kompresi gambar & Impor CSV lulus test (UI belum diuji manual). Pulihkan dari backup (3b-3) lulus test (UI belum diuji manual).
* Pemulihan: tidak membuat backup otomatis sebelum mengganti data (pratinjau menyarankan unduh backup dulu); memakai satu request (ZIP besar bisa kena batas waktu/`upload_max_filesize`/`post_max_size` PHP); tidak memulihkan akun/kata sandi (`users` memang tidak ada di backup).
* Impor CSV: tidak membaca `.xlsx` (simpan sebagai CSV dulu); nama bulan teks ("5 Desember 2026") dan tanggal serial Excel tidak dikenali; label kategori harus sama dengan nama kategori (spasi/simbol/huruf besar-kecil diabaikan). Pratinjau memuat semua baris (≤ 500) tanpa paginasi.
* Kompresi gambar: unggahan baru dikompres otomatis; lampiran lama baru bisa dikompres ulang lewat `php artisan sobihub:recompress` (3b-6; lossy, belum diuji manual di data nyata).
* Grafik dashboard (3b-2b-1) lulus test, tetapi **tampilan batang CSS belum dilihat di browser/HP**; label bulan singkat mengikuti locale Carbon `id` (`Agt`, `Des`).
* Log belum mencatat: login gagal, teks siap salin/CSV, dan perubahan alokasi otomatis akibat `sync()` (hanya override/reset manual yang dicatat). Belum ada pembersihan log lama (tabel tumbuh terus; kecil untuk single-user).
* Backup disusun dalam satu request tanpa antrean: untuk ribuan lampiran bisa lambat/kena batas waktu PHP; saat itu pindahkan ke job/queue. Hasil ZIP berisi dokumen pribadi - tidak disimpan di server, langsung diunduh.
* File fisik dihapus **setelah** record DB dihapus; jika proses mati di antaranya bisa tersisa file yatim (risiko kecil). Kini ada `php artisan sobihub:orphans` (3b-5) untuk melaporkan/menghapusnya; tidak dijadwalkan otomatis.
* Filter `year`/`month` mengacu ke **periode laporan** (`report_year/report_month`), bukan tanggal transaksi.
* **Belum ada:** tombol "tambah" dengan slot eksplisit langsung dari Explorer (unggah hanya lewat modul sumber); pengingat pergantian semester selain flag `is_transition_month`. (Thumbnail, paginasi → 3b-8; widget akademik/kegiatan → 3b-9.)
* `profiles.academic_status` dan `academic_records.status` sengaja **tidak disinkronkan otomatis** (D-45); dashboard hanya memberi petunjuk bila berbeda.
* Baris unggahan dinamis (Alpine `x-for` dengan `:name`) dan form pengaturan belum dicoba di browser/HP.
* Pos `program` hanya tercatat sebagai dana masuk (ikut Total Sisa Dana); belum ada pengeluaran per pos ini.

---

## 5. Rencana Selanjutnya (Next Steps)

### A. Verifikasi (lakukan lebih dulu)
1. ✅ Fase 2 terverifikasi. **Sekarang:** salin overlay Fase 3a, `php artisan migrate`, lalu `php artisan test` (target 49 test; ZIP-test di-skip bila tanpa ext-zip). Catat hasil di §2 dan perbaiki kegagalan.
2. Uji manual di browser/HP: semester + unggah KRS/KHS → kegiatan Aksi SoBi dengan 2–3 foto (centang atribut) → Explorer (Daftar & Thumbnail, lightbox) → ubah ambang IPK di Pengaturan → hapus lampiran dari halaman edit (regresi form bersarang).
3. Ganti kredensial seed lewat `.env`.

### A2. Verifikasi Fase 3b-2a (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan migrate` (000010) + `php artisan test` lulus (69 test, 360 asersi).
2. Manual: ubah nominal pengeluaran → buka `/log` (lihat nominal lama → baru); Pengaturan → Unduh backup → ekstrak, jalankan `sha256sum -c checksums.sha256`, cek `manifest.json`.

### A3. Verifikasi Fase 3b-2b-2 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 90 lulus.
2. Pastikan `intervention/image` ^4.4 terpasang (sudah ada di `composer.json`) dan GD aktif (`php -m | grep gd`).
3. Manual: unggah foto struk besar dari HP (≥ 3000 px) → cek ukuran/tampilan di lightbox & PDF laporan. Unduh template di `/transactions/import`, isi 3–5 baris (campur `;` dan format `Rp 25.000`), pratinjau, impor, lalu cek `/log` (satu entri "Impor").
4. Di produksi pastikan `CACHE_STORE` bukan `array` (lihat D-38).

### A4. Verifikasi Fase 3b-3 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 101 lulus (tanpa migrasi baru); hasil dicatat di §2.
2. **Manual, di salinan data/dev dulu:** Pengaturan → Unduh backup → ubah/hapus beberapa data → Pulihkan dari backup → cek data, lampiran, dan `/log` (entri "Pemulihan"). Cek juga `upload_max_filesize`/`post_max_size` PHP cukup untuk ukuran backup Anda.

### A5. Verifikasi Fase 3b-4 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 106 lulus (tanpa migrasi baru); hasil dicatat di §2.
2. Manual: keluar lalu masuk lagi → buka `/log` (entri "Keluar" & "Masuk"); unduh PDF/Excel/ZIP dari sebuah laporan → entri "Ekspor" muncul; filter log dengan jenis "Ekspor".

### A6. Verifikasi Fase 3b-5 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 111 lulus (tanpa migrasi baru); hasil dicatat di §2.
2. Manual: `podman compose exec app php artisan sobihub:orphans` (laporan saja). Baca daftarnya; baru bila yakin, `… sobihub:orphans --delete`. Disarankan unduh backup dulu. Jangan menjalankan `--delete` saat ada unggahan/pemulihan berjalan (atau naikkan `--min-age`).

### A7. Verifikasi Fase 3b-6 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 122 lulus bersama 3b-7 (tanpa migrasi baru); hasil dicatat di §2.
2. Manual: unduh backup dulu → `podman compose exec app php artisan sobihub:recompress` (simulasi; baca daftar & total hemat) → bila setuju `… sobihub:recompress --apply` → buka beberapa struk/foto di lightbox & Arsip, unduh PDF laporan dengan lampiran, dan cek `/log` (entri "Kompres ulang"). Opsi `--min-saving=N` dan `--limit=N` bisa dipakai untuk mencoba bertahap.

### A8. Verifikasi Fase 3b-7 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 122 lulus (tanpa migrasi baru); hasil dicatat di §2.
2. Manual: ubah ambang IPK di Pengaturan → buka `/log` (entri "Diubah" subjek Pengaturan, nilai lama → baru); di halaman Dana Masuk ubah nominal satu bulan lalu reset → entri "Override alokasi" dan "Reset alokasi"; simpan Pengaturan tanpa perubahan → tidak ada entri baru.

### A9. Verifikasi Fase 3b-9 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 131 lulus (719 asersi).
2. Manual: dashboard tanpa data (pesan kosong) → tambah semester dengan IPK di bawah ambang (badge "Di Bawah Standar" + peringatan) → tambah kegiatan bulan ini (hitungan & daftar 3 terbaru).

### A10. Verifikasi Fase 3b-10 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 135 lulus (746 asersi).
2. Manual: Arsip → cari sebagian nama file, keterangan, atau nama transaksi; coba toggle Thumbnail, halaman 2, dan tombol Reset. Pencarian bersifat global dan mengabaikan tahun/bulan/folder yang sedang dibuka.

### A11. Verifikasi Fase 3b-11 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 145 lulus bersama 3b-12. (Run pertama 9 gagal: `DashboardController` memakai `$deadline['year']` padahal itu objek service; diperbaiki dengan menyimpan hasil `->next()` ke `$next`. Pelajaran: tes view tidak tertangkap `php -l`; jalankan tes sebelum menandai selesai.)
2. Manual: ubah tanggal sistem/data agar bulan laporan = September atau Februari → kartu biru "Pengingat pergantian semester" muncul sampai semester ada, ditandai pergantian, dan KRS + KHS terunggah. Ubah Status kuliah di Pengaturan agar beda dari semester terbaru → petunjuk di kartu Akademik.

### A12. Verifikasi Fase 3b-12 (test ✅ lulus; tinggal uji manual)
1. ✅ `php artisan test`: 145 lulus (790 asersi).
2. Manual, di lingkungan nyata: `podman compose exec app php artisan sobihub:doctor`. Perbaiki semua baris `✘`; baca baris `!`. Jalankan ulang sebelum deploy dengan `APP_ENV=production` (di sana APP_DEBUG aktif, CACHE_STORE=array, dan sandi seed `password` menjadi gagal).

### Hasil `sobihub:doctor` pertama (19 Des 2026, lokal)
14 baik / 4 peringatan / 0 gagal. Peringatan: `APP_DEBUG` aktif (wajar di dev), `upload_max_filesize` 2M & `post_max_size` 8M (**bug nyata**: validasi mengizinkan 5 MB/file, foto HP > 2 MB ditolak PHP - diperbaiki lewat `docker/php-uploads.ini` yang dipasang di `compose.yaml`: 64M/128M), dan sandi seed `password` (ganti sebelum dipakai nyata). Setelah mengubah `compose.yaml`: `podman compose up -d --force-recreate app`.

### Pra-produksi (status 19 Des 2026)
* ✅ Seluruh fase PRD (1, 2, 3) dan tambahan 3b-3…3b-12 selesai, 145 test lulus.
* ✅ Batas unggah PHP: `docker/php-uploads.ini` dipasang di `compose.yaml` (container `app` dibuat ulang). Verifikasi ulang dengan `sobihub:doctor` - baris `upload_max_filesize`/`post_max_size` harus ✔.
* ⬜ Ganti email & sandi akun seed (tinker, lihat catatan di bawah); `doctor` menandainya gagal di produksi.
* ⬜ Uji manual A1–A12 di browser/HP (dashboard, foto struk dari HP, PDF/Excel/ZIP, backup & restore, Arsip Thumbnail, perintah `orphans`/`recompress`).
* ⬜ Deploy: `APP_ENV=production`, `APP_DEBUG=false`, `CACHE_STORE` bukan `array`, `npm run build`, lalu `php artisan sobihub:doctor` harus 0 gagal.
* Ganti akun seed: `php artisan tinker --execute="App\Models\User::where('email','gilang@sobihub.test')->update(['email'=>'EMAIL_ANDA','password'=>Hash::make('SANDI_BARU')]);"` (query builder tidak men-hash otomatis, jadi `Hash::make` wajib).

### Catatan limiter (19 Des 2026)
`throttle:N,M` polos memakai satu hitungan per pengguna untuk semua rute. Kini rute backup, restore, dan impor CSV memakai limiter bernama di `AppServiceProvider` (kunci = nama limiter + user). Rute baru yang perlu pembatasan sebaiknya ikut pola ini. Login masih `throttle:6,1` (tamu, per IP).

### B. Fase 3b (sisa Report Engine & Polish) - butuh `composer require`
*(Sudah di Fase 3a: tabel `reports`, checklist, editor narasi, teks salin, ZIP/CSV, status + snapshot, hitung mundur dashboard.)*
0. Tabel `reports` (`report_type`, `year`, `month`, `semester_no`, `status` draft/ready/submitted, `narrative_json`, `snapshot_json`, `submitted_at`, `submission_notes`) + model.
2. `ReadinessChecklistService`: identitas lengkap, saldo tidak minus, status bukti tiap transaksi, minimal 1 kegiatan/aksi lingkungan, KRS/KHS bila `is_transition_month`, foto beratribut Sobat Bumi (data sudah tersedia dari Fase 1–2).
3. Editor narasi (draf otomatis dari data harian, disunting per laporan tanpa mengubah sumber) + live preview.
4. Ekspor: PDF (dompdf + fpdi untuk lampiran), Excel (`maatwebsite/excel`; tab Ringkasan/Rincian Biaya Hidup/Rincian UKT/Log Aktivitas), teks siap salin, ZIP (`01_Struk/`, `02_Dokumentasi/`, `03_Akademik/`). Perlu `composer require` - verifikasi di lingkungan dengan Packagist.
5. Alur status `Draft → Siap Submit → Sudah Dilaporkan` + snapshot JSON beku; status laporan & hitung mundur `report_due_day` di dashboard.
6. ✅ Activity Log + backup penuh (Fase 3b-2a, terverifikasi). ✅ Grafik dashboard (3b-2b-1, terverifikasi). ✅ Kompresi gambar + Impor CSV (3b-2b-2, test lulus; uji manual A3 butir 3–4 tersisa). Opsional sesudahnya: ✅ pulihkan dari backup (3b-3, test lulus); ✅ catat ekspor laporan & login di log (3b-4, belum dijalankan), perintah kompres ulang lampiran lama.
7. Tambahkan test dan perbarui dokumen ini.