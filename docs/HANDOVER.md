# Serah Terima (Handover)

Ringkasan untuk orang yang melanjutkan proyek ini. Keputusan lengkap ada di [PROJECT-PLAN.md](PROJECT-PLAN.md),
cara deploy dan operasi di [DEPLOY.md](DEPLOY.md). Dokumen ini tidak memuat password, kunci, atau isi `.env`.

## 1. Peta fitur terhadap brief

| # | Brief | Di mana |
|---|---|---|
| 1 | RBAC | `app/Enums/Permission.php`, `Role`, middleware `permission:`, menu **Role** |
| 2 | Design system | `resources/css/app.css` (token), `resources/views/components/ui/*`, `/styleguide` (login + `settings.view`) |
| 3 | Tema + dark mode | **Pengaturan → Tampilan** (warna utama, sekunder, radius, mode terang/gelap/sistem), `App\Support\Theme` |
| 4 | Email on/off (sistem atau modul) | **Pengaturan → Notifikasi email**, `App\Support\NotificationGate`, modul di `config/notifications.php` |
| 6 | Backup database penuh | menu **Backup database**, `db:backup`, `db:restore` (CLI) |
| 7 | Activity log | menu **Activity log**; model User/Role mencatat sebelum/sesudah; setting mencatat `old` |
| 8 | 2FA | TOTP + recovery code. Aktivasi sukarela lewat menu akun → **Keamanan akun** (butuh password); kewajiban per role di **Keamanan → Autentikasi** |
| 9 | Library dasar | ApexCharts, Flatpickr, Tom Select, Sortable, Dropzone, dompdf, Intervention Image, Heroicons |
| 10 | Go-live checklist | menu **Go-live checklist** (dijalankan lewat tombol, PDF sign-off) |
| 11 | Captcha + toggle | Captcha gambar lokal (`CaptchaService`, GD), **Keamanan → Autentikasi**, darurat: `captcha:disable` |
| 12 | Upload terenkripsi | `App\Services\UploadService`, contoh pemakaian: menu **Berkas** |
| 13 | Maintenance mode | **Sistem → Maintenance**, `MaintenanceMode` middleware |
| 14 | Editor `.env` + rollback | menu **Environment** (nonaktif default, `ENV_EDITOR_ENABLED=true`) |
| 15 | Lockout login | **Keamanan → Autentikasi** |
| 16 | Urutan menu | menu **Menu** |
| 17 | Logo + nama sistem | **Pengaturan → Umum** |
| 18 | Lupa password | `/forgot-password` (butuh `MAIL_*` yang benar) |
| 19 | Master data user | menu **Pengguna** |
| 20 | Sesi aktif | **Keamanan → Sesi aktif** (`/admin/sessions`) |

## 1a. Struktur navigasi

Sidebar berisi dropdown per ranah (grup menu pada tabel `menus`, ikon grup di `config/navigation.php`):
**Data Master** (Pengguna, Role, Berkas), **Keamanan** (Autentikasi, Sesi aktif, Activity log), **Pengaturan**
(Umum, Tampilan, Notifikasi email, Urutan menu), **Sistem** (Backup, Environment, Go-live checklist, Maintenance, Styleguide).
Grup tanpa menu yang boleh dilihat pengguna disembunyikan, dan grup halaman aktif terbuka otomatis. Menu akun
(pojok kanan atas) berisi **Keamanan akun** (ganti password, 2FA pribadi) dan **Keluar**. Menu baru: tambah di `MenuSeeder`
dengan `group_name` yang sesuai; grup dropdown baru didaftarkan di `config/navigation.php`.

## 1b. PWA dan mobile

Manifest dinamis di `App\Http\Controllers\PwaController`, service worker statis di `public/sw.js`, ikon di `public/pwa/`, halaman `/offline`. Daftar tabel memakai kelas `responsive-table` agar tampil sebagai kartu di layar kecil. Peran baru dibuat dari halaman **Data Master → Peran** (tombol Tambah peran).

## 2. Struktur kode

- `app/Services/` — logika bisnis (backup, enkripsi, 2FA, env editor, checklist). Controller tipis.
- `app/Support/` — pembantu statis (`Audit`, `Theme`, `Branding`, `Format`, `Maintenance`, `NotificationGate`).
- `app/Http/Middleware/` — `EnsurePermission`, `EnsurePasswordChanged`, `EnsureUserActive`, `MaintenanceMode`.
- `app/Console/Commands/` — perintah operasional (daftar di DEPLOY.md bagian 7–8).
- `config/` — `uploads`, `backup`, `env_editor`, `checklist`, `notifications`, `activitylog` (daftar field sensitif).
- `routes/console.php` — jadwal: backup harian, `env:rollback-pending`, heartbeat.
- Permission baru: tambah case di `Permission` (+ label), pasang `middleware('permission:'.Permission::X->value)`,
  tambahkan ke `RoleSeeder` bila perlu, dan tambah menu di `MenuSeeder`.
- Modul notifikasi baru: tambahkan di `config/notifications.php`, kirim lewat `NotificationGate::send(...)`.

## 3. Aturan yang harus dijaga

Lihat bagian 7 di PROJECT-PLAN.md. Yang paling sering terlupa:

- Kunci di `storage/app/keys/` jangan masuk repo/paket deploy; tiap environment membuat sendiri.
- Activity log read-only (termasuk update/hapus massal) dan field sensitif diredaksi.
- Restore database hanya CLI. Superadmin terakhir tidak bisa dihapus/diturunkan/dinonaktifkan.
- Konvensi log: `description` = kunci aksi (`login.success`), `event` = jenis perubahan model.
- Jangan memakai `Number::fileSize` / fungsi yang butuh ekstensi `intl` (pakai `App\Support\Format::bytes`).
- Jangan memanggil `env()` di luar `config/` dan seeder (tidak bekerja saat `config:cache`).

## 4. Pengujian

- `php artisan test` (MySQL `website_template_test`), `./vendor/bin/pint --test`, `npm run build`.
- Status terakhir saat serah terima: lihat bagian "Audit kualitas kode" dan Fase 8 di PROJECT-PLAN.md.
- Tes dijalankan juga dengan urutan acak (`--order-by=random`) tanpa kegagalan; jaga agar tes baru memakai
  `RefreshDatabase` dan `freezeTime()` bila bergantung pada waktu.
- Tes hanya membuktikan perilaku kode. Belum diuji dengan layanan nyata: pengiriman email ke SMTP sungguhan,
  dan backup/restore pada database besar.

## 5. Utang dan keterbatasan yang diketahui

- **Restore PDO** memuat seluruh file SQL ke memori (jalur utama klien `mysql` sudah streaming). Rawan untuk database besar
  di hosting tanpa klien `mysql`.
- **Teks Blade** ditulis langsung dalam bahasa Indonesia, belum lewat `__()`; tidak ada folder `lang`.
- **Regenerate recovery code** belum ada (di luar brief); admin dapat mereset 2FA pengguna.
- **`MAIL_SENDMAIL_PATH`** ada di allowlist editor `.env` (menentukan binary transport sendmail). Dibatasi permission `env.update`
  dan 2FA di production; keputusan dibiarkan.
- Unggahan hanya memakai input file biasa (komponen Dropzone belum dipakai); tabel `uploaded_files` tidak menyimpan pengunggah
  (lihat activity log `upload.stored`).
- Kolom `event` di activity log kosong untuk log kustom (sesuai konvensi).
- Hanya satu modul notifikasi (`system`) yang terdaftar sebagai contoh.
- `php artisan db:seed` mereset permission role bawaan ke default.

## 6. Riwayat dan tag Git

Tag fase: `fase-3` … `fase-7`. Tag audit/perbaikan: `audit-1` … `audit-5`, `fase-7-audit`, `fase-7-audit-2`,
`files-example`, dan `fase-8` (akhir). Riwayat Git tidak ditulis ulang dan tag lama tidak dipindahkan.
