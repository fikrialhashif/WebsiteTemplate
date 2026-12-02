# Website Template

Template website reusable berbasis **Laravel 13** (Blade + Tailwind CSS v4 + Alpine.js + Vite, PHP 8.3, MySQL 8).
Fondasinya sudah siap pakai: RBAC, design system + tema + dark mode, 2FA, captcha, lockout login, activity log,
backup database terenkripsi, enkripsi file upload, editor `.env` dengan rollback, mode maintenance, dan go-live checklist.

## Dokumen

| Dokumen | Isi |
|---|---|
| [docs/BRIEF.md](docs/BRIEF.md) | Brief asli (20 poin) |
| [docs/PROJECT-PLAN.md](docs/PROJECT-PLAN.md) | Keputusan, aturan, skema, status fase, hasil audit |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Deploy ke VPS dan shared hosting, operasi, kondisi darurat |
| [docs/HANDOVER.md](docs/HANDOVER.md) | Serah terima: peta fitur, perintah operasional, utang yang diketahui |

## Menjalankan secara lokal

Prasyarat: PHP 8.3 (ekstensi `openssl`, `pdo_mysql`, `mbstring`, `gd`, `zip`, `fileinfo`), Composer, Node.js, MySQL 8.

```bash
composer install
cp .env.example .env          # lalu isi DB_USERNAME / DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan db:seed           # membuat role, menu, pengaturan, dan superadmin
npm install
npm run build                 # atau: npm run dev
php artisan serve
```

- Superadmin dibuat dari `SUPERADMIN_EMAIL` / `SUPERADMIN_PASSWORD`. Bila password kosong (di luar production),
  password sementara ditampilkan di terminal saat `db:seed`. Pengguna diminta menggantinya saat login pertama.
- Backup manual dan job lain berjalan lewat antrean: jalankan `php artisan queue:work` di terminal lain.
- Jadwal (backup harian, heartbeat, rollback `.env` otomatis) membutuhkan `php artisan schedule:work` secara lokal.

## Tes

```bash
php artisan test              # perlu database MySQL kosong bernama website_template_test
./vendor/bin/pint --test      # gaya kode
npm run build                 # build aset
```

Tes memakai MySQL sungguhan (bukan SQLite) dengan kredensial di `phpunit.xml` (`root`, tanpa password);
ubah di sana bila konfigurasi lokal Anda berbeda. Nilai lain dibaca dari `.env.testing` (tidak ikut repo) atau, bila
tidak ada, dari `.env`.

## Aturan penting

- **Kunci enkripsi tidak pernah di-commit dan tidak ikut deploy.** Setiap environment membuat kuncinya sendiri
  (`storage/app/keys/`). Lihat [docs/DEPLOY.md](docs/DEPLOY.md).
- Restore database **hanya lewat CLI** (`php artisan db:restore`).
- Perubahan keputusan proyek dicatat di [docs/PROJECT-PLAN.md](docs/PROJECT-PLAN.md).

## Lisensi

Proyek ini dibangun di atas Laravel (lisensi MIT).
