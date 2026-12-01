# PROJECT PLAN — Website Template (Laravel 13)

> Dokumen ini adalah sumber acuan utama proyek. Setiap perubahan keputusan, asumsi, atau status fase **wajib** diperbarui di sini.
> Dokumen ini **tidak boleh** memuat password, kunci enkripsi, APP_KEY, atau isi `.env`.

---

## 1. Tujuan

Membangun satu template website berbasis Laravel yang dapat dipakai ulang untuk proyek-proyek berikutnya. Template harus punya fondasi keamanan, RBAC, design system, dan operasional (backup, audit, konfigurasi) yang siap dipakai tanpa membangun ulang dari nol.

## 2. Kriteria Wajib (ringkasan 20 poin brief)

1. RBAC (role & permission) dengan UI pengelolaan.
2. Design system reusable (komponen Blade + token desain).
3. Theming: light / dark / system, tanpa flash saat load.
4. Toggle notifikasi email global dan per-modul.
5. Backup database (jadwal + manual + unduh).
6. Activity log / audit trail yang read-only.
7. Autentikasi dua faktor (2FA / TOTP).
8. Captcha pada form login (dapat diaktifkan/matikan).
9. Enkripsi file upload di storage.
10. Maintenance mode dengan akses khusus superadmin.
11. Editor `.env` dari panel admin (allowlist).
12. Lockout login (akun + opsi IP).
13. Pengurutan menu (menu order) dari panel.
14. Pengaturan logo dan nama aplikasi.
15. Forgot password / reset password.
16. Master data Users (dan Roles).
17. Session viewer (sesi aktif + login time).
18. Go-live checklist / wizard kesiapan produksi.
19. Pemilihan dependency yang minimal dan tepat guna.
20. Panduan deploy (VPS + shared hosting) dan handover.

## 3. Keputusan Final & Alasan

### 3.1 Stack & versi

- **Laravel 13** (`laravel/framework` terkunci pada `v13.44.1`). Laravel tidak lagi merilis LTS sejak v6; 13 adalah jalur rilis terbaru dengan dukungan keamanan hingga sekitar Maret 2028. Alasan: fitur modern tanpa mengorbankan dukungan.
- **PHP 8.3** (`config.platform.php = 8.3.0`). Mesin pengembangan memakai PHP 8.3.35.
- **Blade + Tailwind CSS v4 + Alpine.js + Vite**. Alasan: ringan, konsisten dengan proyek sebelumnya (`D:\SistemPeminjamanRuangan`), mudah dibuat design system berbasis komponen.
- **MySQL 8** (lokal: Laragon MySQL 8.4.3).
- **Testing: PHPUnit** + database tes MySQL terpisah.

### 3.2 Environment lokal

- PHP ekstensi yang tersedia: `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `zip`.
- **Tidak tersedia:** `sodium`, `imagick` → desain enkripsi memakai OpenSSL (AES-256-GCM), dan pengolahan gambar memakai GD.
- Database: `website_template` (dev) dan `website_template_test` (tes). Kredensial hanya di `.env` / `.env.testing`.
- Binary `mysql`/`mysqldump` tidak ada di PATH; path Laragon dipakai eksplisit oleh BackupService bila tersedia.

### 3.3 Target deployment

- **VPS** dan **shared hosting**. Fitur backup mendeteksi ketersediaan `mysqldump`; jika tidak ada, memakai dumper PHP per-batch. Restore DB hanya lewat CLI agar kompatibel dengan shared hosting.

### 3.4 RBAC

- Role awal: `superadmin`, `admin`, `user` (di-seed).
- Permission berupa enum di kode; role dapat dikelola dari master data (slug + daftar permission), role sistem dilindungi (`is_protected`).
- Middleware `CheckRole` + policy/gate. Superadmin tidak dapat dihapus/diturunkan oleh admin biasa.

### 3.5 Captcha

- **Cloudflare Turnstile** (gratis, dapat dimatikan). Site key plaintext; secret key disimpan **terenkripsi** di settings. Wajib aktif di production (divalidasi go-live checklist).

### 3.6 Go-live checklist

Memeriksa minimal: PHP ≥ 8.3, `APP_KEY` bukan default, file kunci ada dan berada di luar `public/`, GD/Imagick tersedia, captcha aktif di production, `SESSION_DRIVER=database`, metode backup aktif. **Gagal** bila `DB_USERNAME=root` atau `DB_PASSWORD` kosong di production.

### 3.7 Enkripsi file upload

- **AES-256-GCM + AAD** (karena `sodium` tidak tersedia).
- Header file: `FENC`, versi, `key_id`, `chunk_size`, `original_size`; AAD mengikat `chunk_index` dan flag final sehingga **reorder/truncation harus gagal** (diuji).
- Nonce = prefix acak per file + counter per chunk.
- Integritas isi memakai **HMAC-SHA256** (subkey via HKDF) → disimpan sebagai `content_hmac`.
- Kunci: `storage/app/keys/uploads/{key_id}.key`; rotasi via `php artisan uploads:rotate-key`.

### 3.8 Kunci enkripsi & backup `.env`

- Kunci enkripsi **selalu berada di luar repo** dan tidak pernah dikirim ke server; dibuat ulang di server melalui artisan.
- Backup `.env` memakai kunci terpisah: `storage/app/keys/envbackup.key`.
- Alur backup `.env`: enkripsi → `config:clear` (+ `config:cache` bila sebelumnya cached) → `queue:restart`. Restore via UI dan `php artisan env:restore`.
- Editor `.env` memakai allowlist; **`SESSION_DRIVER` dan `QUEUE_CONNECTION` dikecualikan**, **`APP_KEY` dikunci**.

### 3.9 Backup database

- `BackupService` kustom (bukan `spatie/laravel-backup`): `mysqldump` bila tersedia, fallback dumper PHP per-batch.
- Restore **hanya** via CLI `php artisan db:restore` (tidak diekspos ke UI).
- Tes wajib: backup → restore.
- Password zip opsional; fallback enkripsi memakai app-key.
- Unduh/restore tercatat di activity log.
- Pengaman retensi: **jangan hapus backup terakhir**, simpan minimal N backup terbaru, nilai retensi 0 tidak diizinkan tanpa konfirmasi eksplisit.

### 3.10 Activity log & sesi

- `spatie/laravel-activitylog` dipin `^4.12.3` (5.x membutuhkan PHP ^8.4).
- Event auth/session dicatat manual lalu digabung (tanpa tabel `security_events` terpisah).
- Log **read-only**, dengan redaksi field sensitif.
- Kolom tambahan: `ip`, `user_agent`, `url`, `method`, `route`, `session_id`.
- `login_at` dicatat per sesi (session viewer).
- Menu inti memakai `is_core` dan tidak boleh disembunyikan.

### 3.11 2FA & lockout

- 2FA berbasis TOTP, anti-replay via `two_factor_last_used_at`, tersedia recovery codes.
- Kode 2FA salah ikut dihitung dalam lockout.
- Reset 2FA via `php artisan 2fa:reset {user}`.
- Lockout: akun secara dinamis + opsi IP (`security.lockout_ip_enabled`). Unlock via `php artisan user:unlock {email}`.

### 3.12 Retensi data (default, dapat diubah)

| Data | Retensi |
|---|---|
| Activity log | 180 hari |
| Login attempts | 90 hari |
| Backup `.env` | 30 hari |
| Backup database | 7 hari |

### 3.13 Dependency yang dipakai

- `laravel/framework` (13.44.1)
- `spatie/laravel-activitylog` ^4.12.3 — audit trail
- `maatwebsite/excel` 4.0.7 — ekspor impor master data
- `barryvdh/laravel-dompdf` 3.1.2 — ekspor PDF
- `intervention/image` 4.4.2 — olah gambar (logo/avatar) via GD
- `pragmarx/google2fa-laravel` 3.0.1 + `bacon/bacon-qr-code` 3.1.1 — TOTP & QR
- `blade-ui-kit/blade-heroicons` 2.7.0 — ikon

### 3.14 Dependency yang TIDAK dipakai (dan alasannya)

- `laravel/sanctum` — dihapus; aplikasi session-based, tidak butuh API token.
- `spatie/laravel-backup` — diganti `BackupService` kustom (kontrol restore/preflight/retensi).
- `jackiedo/dotenv-editor` — tidak kompatibel; hanya mendukung illuminate ≤ 10.
- `jenssegers/agent` — tidak dirawat (terakhir 2020); diganti `UserAgentService` berbasis regex.
- `ext-sodium` / `ext-imagick` — tidak tersedia di mesin; jangan dijadikan hard dependency.

## 4. Asumsi yang Disetujui (7)

1. Bahasa default **Indonesia**, struktur siap i18n.
2. Role awal **superadmin / admin / user**.
3. **Master data hanya Users dan Roles** (tanpa Departments).
4. **Testing memakai PHPUnit**.
5. **Email transaksional tetap dikirim** walau notifikasi non-transaksional dimatikan.
6. **Logo bersifat publik** (pengecualian poin 12 enkripsi/akses file).
7. **Backup harian dengan retensi 7 hari** sebagai default.

## 5. Skema Database Inti

- `users` — kredensial, `role_id`, `is_active`, kolom 2FA (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `two_factor_last_used_at`), soft deletes.
- `roles` — `slug`, `name`, `permissions` (JSON), `is_protected`.
- `settings` — `key`, `value`, `group`, `type`, `is_secret` (nilai secret terenkripsi).
- `menus` — `parent_id`, `label`, `route`, `icon`, `order`, `is_core`, `is_visible`, `permission`.
- `notification_preferences` — target global/per-user, `module`, `email_enabled`.
- `sessions` — tabel sesi Laravel + `login_at`, `ip_address`, `user_agent`.
- `activity_log` — tabel Spatie + kolom `ip`, `user_agent`, `url`, `method`, `route`, `session_id`.
- `login_attempts` — `email`, `ip`, `user_agent`, `successful`, `created_at`.
- `uploaded_files` — `original_name`, `stored_name`, `key_id`, `mime`, `size`, `content_hmac`, `chunk_count`, `status`.
- `backups` — `filename`, `disk`, `size`, `method`, `checksum`, `encrypted`, `created_by`.
- `env_backups` — `filename`, `checksum`, `created_by`.
- Tabel bawaan Laravel: `password_reset_tokens`, `cache`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

## 6. Fase 0–8

### Fase 0 — Scaffold & lock dependency ✅ SELESAI

- [x] Laravel 13 di-scaffold, `laravel/framework v13.44.1`.
- [x] `config.platform.php = 8.3.0`; `ext-*` didaftarkan di `composer.json`.
- [x] Dependency di-lock; `composer validate --strict` valid; `check-platform-reqs` semua success.
- [x] `.env` dev + `.env.testing` + `phpunit.xml` diarahkan ke MySQL Laragon; DB dev & tes dibuat.
- [x] Migrasi awal berhasil di kedua DB; `php artisan test` lulus (2 tes).
- [ ] `docs/PROJECT-PLAN.md` dibuat dan ditautkan di README (sedang diselesaikan).
- [ ] `git init` + commit awal.

### Fase 1 — Fondasi aplikasi

- [ ] Konfigurasi aplikasi, locale `id`, timezone.
- [ ] Design system: token warna, tipografi, komponen Blade.
- [ ] Layout admin + auth, theming light/dark/system dengan anti-flash.
- [ ] Dasar settings + fondasi activity log (instalasi & konfigurasi).

### Fase 2 — Auth, RBAC, master data

- [ ] Login, forgot/reset password; seed superadmin.
- [ ] RBAC (role, permission, middleware, policy).
- [ ] Master data Users + Roles.
- [ ] Activity log event auth/session + redaksi + kolom tambahan.

### Fase 3 — Settings lanjutan

- [ ] Branding (logo publik, nama aplikasi).
- [ ] Menu order (`is_core` tidak dapat disembunyikan).
- [ ] Toggle notifikasi email global + per-modul.

### Fase 4 — Keamanan

- [ ] 2FA TOTP (anti-replay, recovery codes, reset CLI).
- [ ] Lockout akun + opsi IP, `user:unlock`.
- [ ] Captcha Turnstile (toggle, wajib di production).
- [ ] Session viewer.
- [ ] Maintenance mode kustom (login + superadmin).

### Fase 5 — Enkripsi file upload

- [ ] AES-256-GCM + AAD per chunk, HMAC integritas.
- [ ] Key management + `uploads:rotate-key`.
- [ ] Tes reorder & truncation harus gagal.

### Fase 6 — Backup database

- [ ] `BackupService` (mysqldump + fallback PHP per-batch).
- [ ] Jadwal harian + manual + unduh; restore CLI `db:restore`.
- [ ] Tes backup → restore; pengaman retensi.

### Fase 7 — `.env` editor & go-live

- [ ] Editor `.env` allowlist (tanpa SESSION_DRIVER/QUEUE_CONNECTION, APP_KEY terkunci).
- [ ] Backup `.env` terenkripsi + `env:restore`.
- [ ] Go-live checklist otomatis.

### Fase 8 — Testing, deploy, handover

- [ ] Uji menyeluruh (fitur + keamanan).
- [ ] Dokumentasi deploy VPS & shared hosting (kecualikan `storage/app/keys`).
- [ ] Handover.

## 7. Aturan yang Tidak Boleh Dilanggar

1. Kunci enkripsi (upload, env backup, APP_KEY) **tidak pernah** di-commit atau dikirim ke server; dibuat di server.
2. Backup deploy **wajib mengecualikan** `storage/app/keys`; sertakan langkah generate kunci di server.
3. `APP_KEY` **terkunci** di editor `.env`.
4. Restore database **hanya via CLI**, tidak via UI/web.
5. Activity log bersifat **read-only** dan field sensitif diredaksi.
6. `SESSION_DRIVER` dan `QUEUE_CONNECTION` **tidak** dapat diubah lewat editor `.env`.
7. Retensi tidak boleh menghapus backup terakhir; retensi 0 butuh konfirmasi eksplisit.
8. Jangan menulis password/kunci/isi `.env` ke dokumen ini atau repo.

## 8. Risiko Diketahui

- **Editor `.env`** berisiko tinggi → allowlist ketat, APP_KEY terkunci, backup terenkripsi sebelum menulis.
- **Kunci per-environment** tidak portabel → deploy lintas server perlu generate ulang (data terenkripsi tidak dapat dibuka dengan kunci lain).
- **Shared hosting** tanpa `mysqldump` → fallback dumper PHP lebih lambat dan rawan timeout untuk DB besar.
- **`sodium`/`imagick` tidak ada** → hanya OpenSSL + GD yang boleh dipakai.
- **Pin PHP 8.3** menahan upgrade paket yang butuh 8.4 (mis. activitylog 5.x) sampai platform dinaikkan.
- **Restore DB berisiko** menimpa data → hanya CLI + konfirmasi + backup pre-restore.
- **Maintenance mode** dapat memblokir admin → pastikan jalur login + superadmin selalu terbuka.
