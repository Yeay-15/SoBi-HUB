# SoBiHub - Paket Fase 1 (overlay Laravel)

Salin seluruh isi folder ini ke **root proyek Laravel** Anda (gabungkan folder; ia menimpa `routes/web.php`, `resources/js/app.js`, `database/seeders/DatabaseSeeder.php`, dan menambah file baru). Tidak ada file skeleton lain yang diubah.

```bash
# 1. dari root proyek
npm install alpinejs

# 2. .env
#    APP_NAME=SoBiHub
#    APP_LOCALE=id
#    SOBIHUB_EMAIL=emailanda@contoh.com      # opsional, default gilang@sobihub.test
#    SOBIHUB_PASSWORD=ganti-ini               # opsional, default "password"

# 3. database & test
php artisan migrate:fresh --seed
php artisan test

# 4. jalankan
npm run dev        # terminal 1
php artisan serve  # terminal 2
```

Catat hasil `migrate:fresh --seed` dan `php artisan test` ke bagian 2 `HANDOFF.md` - keduanya **belum pernah dijalankan** pada kode ini.
