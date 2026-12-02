# PROJECT PLAN — Website Template (Laravel 13)

> Dokumen ini adalah sumber acuan utama proyek. Setiap perubahan keputusan, asumsi, atau status fase **wajib** diperbarui di sini.
> Dokumen ini **tidak boleh** memuat password, kunci enkripsi, APP_KEY, atau isi `.env`.
> Brief asli (kata per kata): [`docs/BRIEF.md`](BRIEF.md).

---

## 1. Tujuan

Membangun satu template website berbasis Laravel yang dapat dipakai ulang untuk proyek-proyek berikutnya. Template harus punya fondasi keamanan, RBAC, design system, dan operasional (backup, audit, konfigurasi) yang siap dipakai tanpa membangun ulang dari nol.

## 2. Kriteria Wajib

Seluruh kriteria wajib mengacu **kata per kata** ke brief asli: [`docs/BRIEF.md`](BRIEF.md) poin **1–20**. Dokumen ini tidak mengulang isi brief; setiap keputusan di bawah dirujuk ke nomor brief terkait.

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
- **Setelah deploy, buat kunci backup di server** dengan `php artisan backup:generate-key`. Perintah hanya menampilkan fingerprint, tidak pernah menampilkan atau menyalin isi kunci. Jangan menyalin `storage/app/keys/backup.key` dari lokal.
- Pada Fase 7, kunci backup `.env` dibuat dengan `php artisan env-key:generate` dengan pola yang sama. Backup dan restore gagal dengan pesan yang meminta perintah tersebut bila kunci belum ada di staging/production.

### 3.4 RBAC (brief 1)

- Role awal: `superadmin`, `admin`, `user` (di-seed).
- Permission berupa enum di kode; role dapat dikelola dari master data (slug + daftar permission), role sistem dilindungi (`is_protected`).
- Middleware `EnsurePermission` + `User::can()` sebagai satu pintu permission berbasis enum; superadmin melewati pengecekan.
- **Penugasan role: satu `role_id` per user (bukan pivot `role_user`).** Alasan: otorisasi tunggal lebih sederhana dan tidak ambigu, mencegah konflik permission antar-role, dan konsisten dengan pola template sebelumnya. Multi-role dapat ditambahkan lewat migrasi bila benar-benar dibutuhkan.
- **Superadmin terakhir tidak dapat dihapus, diturunkan, atau dinonaktifkan oleh siapa pun** (termasuk dirinya sendiri).
- **Aksi admin tidak dapat menonaktifkan atau menghapus akun sendiri.** Lockout login dipulihkan operator lewat `php artisan user:unlock {email}`; IP lockout memakai cache dengan opsi `security.lockout_ip_enabled`.

### 3.5 Captcha

- **Captcha gambar lokal** (GD, tanpa layanan luar; dapat dimatikan). Kode 5 karakter tanpa karakter yang mudah tertukar, hanya hash HMAC yang disimpan di sesi, berlaku 5 menit, sekali pakai (setiap tebakan menghabiskan kode). Menggantikan Cloudflare Turnstile atas permintaan pemilik proyek; lebih lemah daripada layanan eksternal tetapi tanpa ketergantungan luar, dan dicatat sebagai `shortcut:` di `CaptchaService`.
- Alur login: gambar captcha berada di card login yang sama (tanpa halaman terpisah). Captcha diperiksa **lebih dulu**; bila salah, password tidak dievaluasi dan tidak dihitung sebagai gagal login. Lalu password → 2FA (jika ada) → sesi.

### 3.6 Go-live checklist

- Dijalankan **manual lewat tombol**, bukan saat halaman dibuka. Profil `local`/`testing` bersifat informasional; staging/production memakai hasil final.
- Grup **Server**: PHP ≥ 8.3, ekstensi `openssl`/`pdo`/`mbstring`, `storage` + `bootstrap/cache` writable, `public/branding` tersedia/writable, dukungan `imagewebp` (fallback PNG = warning).
- Grup **Keamanan**: `APP_DEBUG` mati di production, `APP_KEY` tersedia, `APP_URL` HTTPS di production, 2FA seluruh superadmin, email seeder bawaan, password awal superadmin, dan probe URL `/.env`, `/.git/config`, `/composer.json`, `/artisan`, `/storage/logs/laravel.log`, `/storage/app/keys` (403/404 pass, 200 fail, 200 `composer.json` = document root salah, unreachable warning).
- Grup **Data & Backup**: koneksi database + tabel `migrations`/`users`, backup sukses terbaru tidak stale, kunci backup database dan kunci backup `.env` tersedia.
- Grup **Operasional**: heartbeat scheduler/queue, driver queue, dan item manual (email uji, restore backup, rollback deploy).
- Hasil disimpan di `checklist_runs`, status manual per environment di `checklist_states`, audit `checklist.run`, dan sign-off PDF tanpa secret tersedia dari halaman checklist.

### 3.7 Enkripsi file upload

- **AES-256-GCM + AAD** (karena `sodium` tidak tersedia).
- Header file: `FENC`, versi, `key_id`, `chunk_size`, `original_size`, `nonce_prefix`; AAD mengikat `chunk_index` dan flag final sehingga **reorder/truncation harus gagal** (diuji).
- Nonce = prefix acak per file + counter per chunk.
- Integritas isi memakai **HMAC-SHA256** (subkey via HKDF) → disimpan sebagai `content_hmac`.
- Kunci: `storage/app/keys/uploads/{key_id}.key`; rotasi via `php artisan uploads:rotate-key`.

### 3.8 Kunci enkripsi & backup `.env` (brief 12, 13, 14)

- Kunci enkripsi hanya berada di environment lokal masing-masing dan **tidak ikut deploy** ke staging/production.
- **Setiap environment membuat kunci sendiri** (lokal, staging, production) melalui artisan; kunci tidak portabel dan tidak boleh disalin antar-environment.
- **Paket deploy dan backup database tidak boleh memuat** `storage/app/keys/` (juga tidak boleh memuat `.env`).
- Backup `.env` memakai kunci terpisah: `storage/app/keys/envbackup.key`, dibuat eksplisit di staging/production via `php artisan env-key:generate`.
- Backup `.env` terenkripsi dengan metadata sidecar tanpa secret; retensi 30 hari + minimal 5 terbaru, dan last-known-good tidak pernah dihapus.
- Editor `.env` memakai allowlist; **`SESSION_DRIVER` dan `QUEUE_CONNECTION` dikecualikan**, **`APP_KEY` dikunci**. Secret (`APP_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`) dimask; kosong = tidak berubah, hapus harus eksplisit.
- Simpan `.env`: cek pending + hash versi file → validasi nilai → uji koneksi DB/SMTP jika key terkait berubah → backup pre-change → tulis file → buat pending terenkripsi (TTL 10 menit) → `config:clear`.
- Konfirmasi harus request baru oleh user yang sama; backup yang dikonfirmasi menjadi last-known-good. Tanpa konfirmasi, `env:rollback-pending` (scheduler tiap menit) mengembalikan file dan membersihkan pending.
- Restore manual via UI atau `php artisan env:restore`; di production wajib mengetik nama environment + nama file, membuat backup pre-restore, dan mendukung `--force-key-change`. Reload hanya menghapus `bootstrap/cache/config.php` + `config:clear`; tidak menjalankan `config:cache` di dalam proses.
- **Enkripsi zip backup database tidak memakai `APP_KEY`**: memakai key file terpisah `storage/app/keys/backup.key`, atau **mewajibkan password** yang diberikan saat backup.

### 3.9 Backup database

- `BackupService` kustom (bukan `spatie/laravel-backup`): `mysqldump` bila tersedia, fallback dumper PHP per-batch.
- Restore **hanya** via CLI `php artisan db:restore` (tidak diekspos ke UI).
- Tes wajib: backup → restore.
- Enkripsi zip: **wajib password**, atau memakai key file terpisah `storage/app/keys/backup.key` — **tidak** memakai `APP_KEY`.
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
- **JS (dibundel via Vite, dipasang Fase 1):** `alpinejs`, `apexcharts`, `flatpickr`, `sortablejs`, `tom-select`, `dropzone`.
  - `alpinejs` — interaktivitas UI ringan.
  - `apexcharts` — grafik/statistik untuk modul mendatang.
  - `flatpickr` — date/time picker.
  - `sortablejs` — drag-and-drop (mis. menu order).
  - `tom-select` — select dengan pencarian/tag.
  - `dropzone` — upload drag-and-drop.

### 3.14 Dependency yang TIDAK dipakai (dan alasannya)

- `laravel/sanctum` — dihapus; aplikasi session-based, tidak butuh API token.
- `spatie/laravel-backup` — diganti `BackupService` kustom (kontrol restore/preflight/retensi).
- `jackiedo/dotenv-editor` — tidak kompatibel; hanya mendukung illuminate ≤ 10.
- `jenssegers/agent` — tidak dirawat (terakhir 2020); diganti `UserAgentService` berbasis regex.
- `ext-sodium` / `ext-imagick` — tidak tersedia di mesin; jangan dijadikan hard dependency.

### 3.15 Pemuatan aset & design token (brief 2, 3, 9)

- Global hanya **Alpine + CSS inti**. `ApexCharts`, `Flatpickr`, `Tom Select`, `SortableJS`, `Dropzone` dimuat lewat `import()` dinamis oleh komponen `x-ui` yang memakainya (`x-ui.chart`, `x-ui.date-picker`, `x-ui.select`, `x-ui.sortable`, `x-ui.dropzone`).
- Target halaman login: **< 150 KB gzip** (aset global).
- Komponen `x-ui` **tidak boleh** memakai warna hex atau utility warna Tailwind literal; semua lewat CSS variable token (`--primary`, `--secondary`, `--danger`, dst.). Diuji otomatis.

### 3.16 Activity log read-only & redaksi (brief 7)

- Model `App\Models\Activity` menggantikan model Spatie.
- Field sensitif (`password`, `token`, `secret`, `api_key`, dst.) diredaksi menjadi `[REDACTED]` sebelum disimpan (rekursif, case-insensitive).
- `update()` dan `delete()` pada activity log, termasuk lewat query massal (`Activity::query()->delete()/update()`), **ditolak** (`DomainException`); diuji.

### 3.17 Notifikasi email (brief 4)

- Setting hanya **global** (seluruh sistem) dan **per modul** — **tanpa preferensi per user**.
- Disimpan di tabel `notification_settings` dengan `module` nullable (`null` = global) dan `email_enabled`.
- Email efektif aktif = toggle **global AND modul**; modul tanpa baris dianggap aktif.
- Email transaksional (reset password, verifikasi) tetap dikirim walau notifikasi non-transaksional dimatikan.

## 4. Asumsi yang Disetujui (7)

1. Bahasa default **Indonesia**, struktur siap i18n.
2. Role awal **superadmin / admin / user**.
3. **Master data hanya Users dan Roles** (tanpa Departments).
4. **Testing memakai PHPUnit**.
5. **Email transaksional tetap dikirim** walau notifikasi non-transaksional dimatikan.
6. **Logo bersifat publik** — pengecualian **poin 12 brief** (kewajiban enkripsi semua file upload), karena logo harus dapat diakses tanpa autentikasi. Logo disimpan di disk `branding` (root `public/branding`) via `App\Support\Branding`. File upload lain tetap terenkripsi.
7. **Backup harian dengan retensi 7 hari** sebagai default.

## 5. Skema Database Inti

- `users` — kredensial, `role_id` (satu role per user), `is_active`; kolom keamanan: `failed_login_attempts`, `locked_until`, `must_change_password`, `last_login_at`, `last_login_ip`; kolom 2FA ditambahkan di Fase 4.
- `roles` — `slug`, `name`, `permissions` (JSON), `is_protected`.
- `settings` — `key`, `value`, `group`, `type`, `is_secret` (nilai secret terenkripsi).
- `menus` — `slug` (unik), `label`, `route`, `icon`, `group_name`, `sort_order`, `is_core`, `is_visible`, `permission` (sidebar dirender dari DB, difilter permission, `is_core` selalu tampil).
- `notification_settings` — `module` **nullable** (`null` = global), `email_enabled`; **tanpa** `user_id` (tidak ada preferensi per user).
- `checklist_runs` — `environment`, `results` (JSON), `run_by` (hasil checklist otomatis).
- `checklist_states` — `environment`, `key`, `status`, `note`, `checked_at`, `checked_by` (status item manual per environment).
- `sessions` — tabel sesi Laravel + `login_at`, `ip_address`, `user_agent`.
- `activity_log` — tabel Spatie + kolom `ip`, `user_agent`, `url`, `method`, `route`, `session_id` (terisi otomatis dari request).
- Percobaan login dicatat sebagai event `login.failed`/`login.success` di `activity_log`; lockout IP memakai cache (tanpa tabel `login_attempts`).
- `uploaded_files` — `original_name` **terenkripsi**, `stored_name` **terenkripsi**, `key_id`, `mime`, `size`, `content_hmac`, `chunk_count`, `status` (keduanya memakai encrypted cast Laravel).
- `backups` — `filename`, `disk`, `size`, `method`, `checksum`, `content_hmac`, `encryption`, `key_id`, `trigger_type`, `status`, `error`, `database_name`, `database_version`, `migration_version`, `created_by`.
- `env_backups` — `filename`, `environment`, `size`, `checksum`, `key_id`, `reason`, `is_last_known_good`, `created_by`.
- Tabel bawaan Laravel: `password_reset_tokens`, `cache`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

## 6. Fase 0–8

> **Tes ditulis di setiap fase** (bukan menunggu Fase 8). Fase 8 hanya regresi akhir dan deploy.

### Fase 0 — Scaffold & lock dependency ✅ SELESAI

- [x] Laravel 13 di-scaffold, `laravel/framework v13.44.1`.
- [x] `config.platform.php = 8.3.0`; `ext-*` didaftarkan di `composer.json`.
- [x] Dependency di-lock; `composer validate --strict` valid; `check-platform-reqs` semua success.
- [x] `.env` dev + `.env.testing` + `phpunit.xml` diarahkan ke MySQL Laragon; DB dev & tes dibuat.
- [x] Migrasi awal berhasil di kedua DB; `php artisan test` lulus (2 tes).
- [x] `docs/PROJECT-PLAN.md` dibuat dan ditautkan di README.
- [x] `git init` + commit awal (`64df459`).

### Fase 1 — Fondasi aplikasi ✅ SELESAI

- [x] Konfigurasi aplikasi, locale `id`, timezone `Asia/Jakarta`.
- [x] **Dependency JS via Vite:** `alpinejs`, `apexcharts`, `flatpickr`, `sortablejs`, `tom-select`, `dropzone`.
- [x] Design system: token warna CSS variables, tipografi, komponen Blade (`x-ui.*`).
- [x] Layout admin + guest, theming light/dark/system dengan anti-flash & toggle.
- [x] Dasar settings (`settings` + model `Setting`, secret terenkripsi) + activity log (config & migrasi).
- [x] Tes Fase 1: theming/anti-flash, komponen inti, settings, locale/timezone; build Vite lulus.
- [x] Bundle dipecah: global Alpine + CSS inti; library berat via `import()` dinamis per komponen `x-ui` (login < 150 KB gzip).
- [x] Activity log read-only + redaksi field sensitif beserta tes.
- [x] Komponen `x-ui` bebas warna literal; diuji otomatis.

### Fase 2 — Auth, RBAC, master data ✅ SELESAI

- [x] Login, forgot/reset password; seed superadmin + role awal.
- [x] **Lockout login** (akun dinamis + opsi IP, `failed_login_attempts`, `locked_until`, `user:unlock`).
- [x] **Captcha** pada login (toggle) — semula Turnstile, kini captcha gambar lokal (lihat 3.5).
- [x] RBAC (role, permission, middleware, proteksi superadmin terakhir, larangan self-deactivate/self-delete).
- [x] Master data Users + Roles; activity log read-only dengan filter permission.
- [x] Activity log event auth (`login.*`, `logout`, `password.*`) + redaksi + kolom konteks request.
- [x] Tes Fase 2: login, lockout (akun + IP), captcha, RBAC, superadmin guard, password reset/change, CRUD admin.
- [x] Validasi: **41 tes lulus (189 assertion)**, Pint lulus, `npm run build` lulus (login ~54,5 KB gzip).

### Fase 3 — Settings lanjutan ✅ SELESAI

- [x] Branding (logo publik pada disk `branding`, nama aplikasi) via `App\Support\Branding`.
- [x] Menu order (`menus` + `sort_order`, `is_core` tidak dapat disembunyikan, sidebar difilter permission).
- [x] Toggle notifikasi email global + per-modul (`notification_settings`, efektif = global AND modul).
- [x] Tes Fase 3: branding (unggah/hapus logo, nama), toggle notifikasi, menu order + visibilitas, halaman settings/menus.
- [x] Validasi: **56 tes lulus (273 assertion)**, Pint lulus, `npm run build` lulus (app JS 117,24 KB / 42,61 KB gzip, app CSS 76,34 KB / 13,89 KB gzip).

### Fase 4 — Keamanan lanjutan

- [x] UI pengaturan captcha (brief poin 11): toggle dan command darurat `captcha:disable` (kunci Turnstile dihapus oleh migrasi).
- [x] Captcha tidak dapat diaktifkan bila ekstensi GD tidak ada; `captcha:disable` tetap jalur darurat operasional.
- [x] UI pengaturan lockout login (brief poin 15): percobaan 3–20, durasi 1–1440 menit, opsi IP, nol ditolak, audit perubahan.
- [x] Fase 3 tidak mencakup UI captcha/lockout; UI diselesaikan pada Fase 4.
- [x] 2FA TOTP: secret terenkripsi, QR dibuat di server tanpa layanan eksternal, recovery codes di-hash (`hash_equals`); sebelum 2FA dikonfirmasi kode dibuat ulang setiap halaman setup dimuat (kode lama batal), setelah itu tidak tampil lagi, anti-replay via `two_factor_last_used_at`, kode salah ikut lockout, tantangan kedaluwarsa 5 menit dan rate-limited, disable butuh konfirmasi password, regenerasi session setelah login, urutan captcha (di form login) → password → 2FA, kewajiban per role, setup-only/logout sebelum setup, `2fa:reset {user}` dan reset admin tercatat.
- [x] Session viewer: waktu aktivitas, hash ID sesi di activity log, browser/OS via UserAgentService dengan tes, sesi aktif, failed attempts, cabut sesi lain; sesi saat ini tidak dapat dicabut dari daftar yang sama.
- [x] Maintenance mode: setting DB, login/logout/`two-factor/setup|challenge|verify`/assets tetap terbuka (`two-factor/disable` tidak), non-superadmin ditolak saat login dan sesi dikeluarkan, halaman 503 + Retry-After, **fail-open saat database tidak terjangkau**, scheduler/Artisan tetap berjalan, status jelas di Pengaturan.
- [x] Tes Fase 4: 2FA, session viewer, maintenance mode.

### Fase 5 — Enkripsi file upload

- [x] AES-256-GCM + AAD per chunk, HMAC integritas.
- [x] Key management + `uploads:rotate-key`.
- [x] Tes Fase 5: reorder & truncation harus gagal, nama file terenkripsi di DB.
- [x] Fondasi layanan selesai. Contoh pemakaian: halaman **Berkas** (`admin/files`, menu `files`) untuk unggah, daftar, unduh (dekripsi ke file sementara lalu dihapus setelah dikirim, `nosniff`), dan hapus; permission `files.view|upload|download|delete` (admin default: lihat, unggah, unduh); batas `uploads.max_kb` (10 MB). Gagal verifikasi (GCM/HMAC) tidak pernah menyajikan berkas.
- [x] Validasi: **102 tes lulus (463 assertion)**, Pint lulus, `npm run build` lulus (app JS 117,24 KB / 42,61 KB gzip, app CSS 76,43 KB / 13,91 KB gzip; warning chunk chart lama).

### Fase 6 — Backup database

- [x] `BackupService` kustom + `DatabaseDumper` (`mysqldump` + fallback PHP per-batch), archive gzip terenkripsi key file terpisah, metadata sidecar, dan `db:backup:sync`.
- [x] Jadwal harian 02:00 Asia/Jakarta, backup manual via queue, UI daftar/status/unduh dengan password ulang, retensi (min. 3 sukses, 7 hari, pre-restore 30 hari), restore CLI `db:restore` + backup pre-restore.
- [x] Tes Fase 6: dump → archive → restore (PHP/PDO dan mysqldump/mysql), retensi, sync, UI/permission/download, peringatan backup stale, dan seeder.
- [x] Kunci backup wajib dibuat eksplisit di staging/production lewat `backup:generate-key`; kunci tidak dibuat otomatis di luar `local`/`testing`, dan backup/restore tanpa kunci gagal dengan pesan jelas.
- [x] Validasi: **138 tes lulus (649 assertion)**, Pint lulus, `npm run build` lulus (app JS 117,24 KB / 42,61 KB gzip, app CSS 76,86 KB / 13,99 KB gzip; warning chunk chart lama 991,87 KB / 297,75 KB gzip).

### Fase 7 — `.env` editor & go-live — SELESAI

- [x] Editor `.env` dengan allowlist, key terkunci, masking secret, cek hash versi file, validasi nilai, dan UI permission (`env.view`, `env.update`, `env.restore`).
- [x] Uji koneksi database kandidat (tabel `migrations`/`users`, opsi database kosong, timeout) dan SMTP kandidat sebelum menulis; pesan error tidak membocorkan kredensial.
- [x] Backup `.env` terenkripsi (`envbackup.key`, metadata sidecar tanpa secret), restore via UI/`env:restore` dengan konfirmasi production, backup pre-restore, dan `--force-key-change`.
- [x] Pending confirmation terenkripsi (TTL 10 menit, hanya user yang sama), last-known-good, rollback manual, serta `env:rollback-pending` terjadwal setiap menit.
- [x] Reload aman: hapus config cache + `config:clear` via subprocess bila tersedia; warning bila tidak.
- [x] Heartbeat scheduler/queue file-based (`app:heartbeat`, `app:heartbeat --status`) dan job queue.
- [x] Go-live checklist otomatis + `checklist_runs`/`checklist_states` (termasuk `public/branding` writable, `imagewebp`/fallback PNG, heartbeat, probe URL, 2FA, backup, kunci), tombol manual, item manual, audit, dan sign-off PDF via dompdf.
- [x] Menu/route editor dan checklist; editor nonaktif = menu tetap tampil dan halaman berisi petunjuk aktivasi (tanpa data), semua aksi menulis 404.
- [x] Tes Fase 7: editor `.env`, parser/writer, backup/restore, pending/rollback, koneksi DB/SMTP, heartbeat, checklist service/UI/PDF, permission, dan restore production 2FA.
- [x] Validasi: **194 tes lulus (936 assertion)**, Pint lulus, `npm run build` lulus (app JS 117,24 KB / 42,61 KB gzip, app CSS 78,43 KB / 14,26 KB gzip; warning chunk chart lama 991,87 KB / 297,75 KB gzip).

### Audit kualitas kode (tag `audit-1` … `audit-5`, `fase-7-audit`)

Audit dilakukan karena Fase 0–7 dikerjakan agent yang laporannya tidak boleh dipercaya begitu saja. Tag fase lama tidak dipindahkan.

- **Bug saat membangun halaman Berkas:** `Number::fileSize` memerlukan ekstensi `intl` (tidak ada di PHP lokal dan tidak dijamin di hosting) sehingga halaman Backup error 500 begitu ada backup sukses; diganti `App\Support\Format::bytes()`.
- **Bug/keamanan diperbaiki (dengan tes):** recovery code 2FA hilang saat setup dimuat ulang; verifikasi 2FA tanpa secret; penghitung percobaan 2FA tidak atomik; pesan/waktu login membocorkan email terdaftar; `two-factor/disable` lolos maintenance; hapus/ubah massal activity log; redirect loop pengguna login yang wajib setup 2FA; akun nonaktif tetap memakai sesi lama (`EnsureUserActive`); `env()` di luar config pada checklist; penulisan `.env` tidak atomik (kini lock file + rename, fallback tulis di tempat bila direktori tidak writable).
- **Kualitas:** dashboard memakai data nyata dari `DashboardController`; `Setting::get` satu query per request (cache dibuang saat simpan dan sebelum tiap job queue); menu core selalu tampil; satu aturan password (`Password::defaults()`); route/Blade memakai enum `Permission`; tes enkripsi memeriksa alasan kegagalan; tes bergantung urutan/waktu diperbaiki (`RefreshDatabase`, `freezeTime`).
- **Keputusan disetujui:** password berubah mencabut sesi lain; halaman Sesi menampilkan sesi semua pengguna dengan gagal login per akun; rollback `.env` di production wajib 2FA; `2fa.enabled` dicatat; skala warna tema tidak lagi disimpan (dihitung saat render); log `settings.*.updated` menyimpan nilai lama di `old`.
- **Utang yang ditunda (disetujui):** restore PDO memuat seluruh SQL ke memori (jalur utama `mysql` streaming); teks Blade belum lewat `__()`; fitur regenerate recovery code (di luar brief).
- **Temuan Fase 8 (sudah diperbaiki):** 2FA sebelumnya tidak dapat diaktifkan lewat UI (setting `security.two_factor_required_roles` tanpa UI/seeder dan tanpa aktivasi sukarela; tes hanya mengaturnya lewat kode). Kini: **Pengaturan → Verifikasi 2 langkah** memilih role wajib 2FA (`security.update`, dicatat `settings.two_factor.updated` dengan nilai lama), dan pengguna login mengaktifkan 2FA dari Dashboard dengan konfirmasi password. Aktivasi bukan login baru (tidak mencatat `login.success`).
- **Temuan uji browser (sudah diperbaiki):** saat maintenance, tamu yang membuka URL terlindungi dialihkan ke login tanpa halaman maintenance (middleware `auth` berjalan lebih dulu) — kini `MaintenanceMode` diprioritaskan sebelum `AuthenticatesRequests`; halaman error 403/404/419/429/500/503 kini bertema (`errors/layout`) dan tetap tampil bila database tak terjangkau; pesan validasi spesifik tampil di halaman Pengaturan.
- **Penataan navigasi (uji web):** sidebar datar dengan 10+ menu dan halaman Pengaturan 9 kartu dipecah menjadi dropdown **Data Master / Keamanan / Pengaturan / Sistem** dan sub-halaman per ranah (`admin/security`, `admin/settings`, `/appearance`, `/notifications`, `/system`); kartu 2FA pribadi dipindah dari Dashboard ke **menu akun → Keamanan akun** (`account/security`).
- **Bug 2FA ditemukan pemilik (sudah diperbaiki):** setelah kode TOTP pertama berhasil, `two_factor_last_used_at` disimpan dalam detik padahal pustaka membandingkan jendela 30 detik, sehingga semua kode TOTP berikutnya ditolak dan hanya recovery code yang bisa dipakai; tes replay lama lulus karena alasan yang salah. Kini disimpan/dibandingkan sebagai jendela waktu dengan jam aplikasi (`now()`), `two_factor_confirmed_at` tidak lagi tertimpa tiap login, dan ada tes login HTTP lintas jendela waktu. Data lama tetap valid tanpa migrasi.
- **Bahasa antarmuka (permintaan pemilik):** seluruh tampilan web kini berbahasa Indonesia. `APP_LOCALE=id` dan fallback `id`; berkas `lang/id/*` (validasi, auth, kata sandi, paginasi, status, aktivitas) dan `lang/id.json`; istilah baku: kata sandi, peran, izin, cadangan, basis data, berkas, log aktivitas, daftar periksa rilis, pemeliharaan, penguncian akun, kode pemulihan, beranda; status/kunci aktivitas ditampilkan lewat `App\Support\Label`; tanggal memakai `translatedFormat` (bulan Indonesia); Flatpickr dan Tom Select berbahasa Indonesia. Kode mesin (kunci log aktivitas, nilai status di database, nama route/permission) dan keluaran CLI tidak diubah.
- **PWA (permintaan pemilik):** aplikasi dapat dipasang di layar utama. `GET /manifest.webmanifest` (dinamis: nama dari Identitas sistem, warna tema dari Tampilan, start `/dashboard`, mode standalone), ikon bawaan di `public/pwa/` (192, 512, maskable), `public/sw.js` (hanya aset `/build/` dan `/pwa/` yang di-cache; halaman HTML tidak pernah di-cache agar data sensitif tidak tersimpan; navigasi saat offline menampilkan `/offline`), pendaftaran di `resources/js/app.js`, tag head di `partials/pwa-head`. Syarat: HTTPS (atau localhost). Manifest, `/offline`, dan ikon tetap dapat dibuka saat mode pemeliharaan. Belum ada tombol "Pasang aplikasi" kustom (memakai prompt bawaan peramban).
- **Mobile:** tabel daftar (`.responsive-table`) tampil sebagai kartu bertumpuk di bawah 768px, label diisi dari judul kolom oleh `app.js`.
- **Peran:** halaman Peran punya tombol "Tambah peran" (izin `roles.manage`): nama wajib unik, slug dibuat dari nama dan tidak boleh bentrok dengan peran yang ada, izin awal opsional; peran "User" kini bernama "Pengguna biasa".
- **Bug editor .env ditemukan pemilik (sudah diperbaiki):** kolom yang dibiarkan kosong untuk kunci yang belum ada ditulis sebagai `KEY=""` (mis. `MAIL_URL=""`); Laravel memperlakukannya sebagai string kosong, bukan null, sehingga pengiriman email gagal dengan "Unsupported mail transport []". Kini kolom kosong untuk kunci yang belum ada tidak ditulis, dan untuk kunci opsional (`env_editor.blank_removes`) yang dikosongkan barisnya dihapus.
- **Catatan:** `MAIL_SENDMAIL_PATH` ada di allowlist editor `.env` (menentukan binary yang dijalankan transport sendmail); dibatasi oleh permission `env.update` dan 2FA di production, belum diubah.
- **Belum disisir penuh:** tes longgar di luar enkripsi, tampilan Blade secara visual, `UserAgentService`.
- **Validasi:** **224 tes lulus (1054 assertion)**, juga pada urutan acak; Pint lulus; `npm run build` lulus.

### Fase 8 — Regresi, deploy, handover

- [x] Regresi akhir: **265 tes lulus (1320 assertion)**, juga pada urutan acak; Pint lulus; `npm run build` lulus; seluruh halaman admin diperiksa di browser (terang/gelap, desktop/mobile).
- [x] Dokumentasi deploy VPS & shared hosting: [`docs/DEPLOY.md`](DEPLOY.md) (paket tanpa `storage/app/keys/`, `.env`, `public/branding/`; direktori writable; scheduler/queue; checklist; darurat). README diganti, `.env.example` dilengkapi dengan tes pengaman.
- [x] Handover: [`docs/HANDOVER.md`](HANDOVER.md).
- [x] Aktivasi 2FA lewat UI (role wajib di Pengaturan + aktivasi sukarela di Dashboard), diverifikasi di browser dari awal sampai tantangan kode saat login.
- [x] `/styleguide` dipertahankan sebagai acuan design system (brief 2) tetapi hanya untuk pengguna login dengan `settings.view`; menunya mengikuti permission yang sama.
- [ ] **Terbuka:** uji dengan SMTP dan database besar nyata.

## 7. Aturan yang Tidak Boleh Dilanggar

1. Kunci enkripsi (upload, env backup, zip backup, APP_KEY) **tidak pernah** di-commit atau dikirim ke server; dibuat di server.
2. Kunci lokal **tidak ikut deploy**; **setiap environment membuat kunci sendiri** dan kunci tidak portabel.
3. **Paket deploy dan backup database tidak boleh memuat** `storage/app/keys/` maupun `.env`.
4. `APP_KEY` **terkunci** di editor `.env`; enkripsi zip backup **tidak** memakai `APP_KEY`.
5. Restore database **hanya via CLI**, tidak via UI/web.
6. Activity log bersifat **read-only** dan field sensitif diredaksi.
7. `SESSION_DRIVER` dan `QUEUE_CONNECTION` **tidak** dapat diubah lewat editor `.env`.
8. Retensi tidak boleh menghapus backup terakhir; retensi 0 butuh konfirmasi eksplisit.
9. **Superadmin terakhir** tidak dapat dihapus, diturunkan, atau dinonaktifkan; user tidak dapat mengunci dirinya sendiri.
10. **Tes ditulis di setiap fase**, bukan ditumpuk di akhir.
11. Jangan menulis password/kunci/isi `.env` ke dokumen ini atau repo.
12. Setiap fase wajib memeriksa dan memakai skill terpasang yang relevan, termasuk `ponytail` dan `using-superpowers`; skill tidak boleh melewati tes, Pint, atau build.
13. Jika skill bertentangan dengan `docs/BRIEF.md` atau dokumen ini, ikuti dokumen proyek dan laporkan konflik.
14. Laporan akhir setiap fase wajib menyebutkan skill yang digunakan.
15. Semua email non-transaksional wajib dikirim melalui `App\Support\NotificationGate`; email transaksional tetap memakai jalur Laravel password reset atau jalur transaksional khusus.
16. Konvensi activity log: `description` berisi kunci aksi mesin (mis. `login.success`, `settings.lockout.updated`), sedangkan `event` berisi jenis perubahan model (mis. `created`, `updated`, `deleted`).

## 8. Risiko Diketahui

- **Editor `.env`** berisiko tinggi → allowlist ketat, APP_KEY terkunci, backup terenkripsi sebelum menulis.
- **Kunci per-environment** tidak portabel → deploy lintas server perlu generate ulang; data terenkripsi (upload, env backup, zip backup) tidak dapat dibuka dengan kunci environment lain.
- **Superadmin terakhir** dapat terkunci karena kesalahan operasional → proteksi di kode + jalur reset CLI wajib diuji.
- **Shared hosting** tanpa `mysqldump` → fallback dumper PHP lebih lambat dan rawan timeout untuk DB besar.
- **`sodium`/`imagick` tidak ada** → hanya OpenSSL + GD yang boleh dipakai.
- **Pin PHP 8.3** menahan upgrade paket yang butuh 8.4 (mis. activitylog 5.x) sampai platform dinaikkan.
- **Restore DB berisiko** menimpa data → hanya CLI + konfirmasi + backup pre-restore.
- **Maintenance mode** dapat memblokir admin → pastikan jalur login + superadmin selalu terbuka.
- **Chunk ApexCharts besar** (±992 KB, ±298 KB gzip) namun dimuat hanya saat `x-ui.chart` dipakai; halaman tanpa chart tetap ringan.
