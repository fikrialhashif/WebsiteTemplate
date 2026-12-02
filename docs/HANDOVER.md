# Serah Terima (Handover)

Ringkasan untuk orang yang melanjutkan proyek ini. Keputusan lengkap ada di [PROJECT-PLAN.md](PROJECT-PLAN.md),
cara deploy dan operasi di [DEPLOY.md](DEPLOY.md). Dokumen ini tidak memuat password, kunci, atau isi `.env`.

## 1. Peta fitur terhadap brief

| # | Brief | Di mana |
|---|---|---|
| 1 | RBAC | `app/Enums/Permission.php`, `Role`, middleware `permission:`, menu **Role** |
| 2 | Design system | `resources/css/app.css` (token), `resources/views/components/ui/*`, `/styleguide` |
| 3 | Tema + dark mode | **Pengaturan → Tema** (warna utama, sekunder, radius, mode terang/gelap/sistem), `App\Support\Theme` |
| 4 | Email on/off (sistem atau modul) | **Pengaturan → Notifikasi**, `App\Support\NotificationGate`, modul di `config/notifications.php` |
| 6 | Backup database penuh | menu **Backup database**, `db:backup`, `db:restore` (CLI) |
| 7 | Activity log | menu **Activity log**; model User/Role mencatat sebelum/sesudah; setting mencatat `old` |
| 8 | 2FA | TOTP + recovery code; kewajiban per role lewat setting `security.two_factor_required_roles`. **Belum ada UI untuk mengaktifkannya** (lihat bagian 5) |
| 9 | Library dasar | ApexCharts, Flatpickr, Tom Select, Sortable, Dropzone, dompdf, Intervention Image, Heroicons |
| 10 | Go-live checklist | menu **Go-live checklist** (dijalankan lewat tombol, PDF sign-off) |
| 11 | Captcha + toggle | Cloudflare Turnstile, **Pengaturan → Captcha**, darurat: `captcha:disable` |
| 12 | Upload terenkripsi | `App\Services\UploadService`, contoh pemakaian: menu **Berkas** |
| 13 | Maintenance mode | **Pengaturan → Maintenance mode**, `MaintenanceMode` middleware |
| 14 | Editor `.env` + rollback | menu **Environment** (nonaktif default, `ENV_EDITOR_ENABLED=true`) |
| 15 | Lockout login | **Pengaturan → Lockout login** |
| 16 | Urutan menu | menu **Menu** |
| 17 | Logo + nama sistem | **Pengaturan → Branding** |
| 18 | Lupa password | `/forgot-password` (butuh `MAIL_*` yang benar) |
| 19 | Master data user | menu **Pengguna** |
| 20 | Sesi aktif | `/admin/sessions` (tautan di **Pengaturan**) |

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
  verifikasi Turnstile dengan akun sungguhan, dan backup/restore pada database besar.

## 5. Utang dan keterbatasan yang diketahui

- **2FA belum bisa diaktifkan dari UI (penting).** Halaman setup 2FA hanya bisa dicapai saat login jika role pengguna masuk daftar
  `security.two_factor_required_roles`, dan tidak ada halaman maupun seeder yang mengisi daftar itu; tidak ada juga tombol
  "aktifkan 2FA" sukarela (hanya "nonaktifkan" bagi yang sudah aktif). Akibatnya 2FA tidak dapat dipakai tanpa mengubah
  setting di database secara manual, dan cek checklist "2FA superadmin" akan gagal. Perlu keputusan: UI pilih role wajib 2FA
  di Pengaturan dan/atau aktivasi sukarela dari halaman akun. Sampai itu dibuat, tes hanya mengatur setting lewat kode.
- **Restore PDO** memuat seluruh file SQL ke memori (jalur utama klien `mysql` sudah streaming). Rawan untuk database besar
  di hosting tanpa klien `mysql`.
- **Teks Blade** ditulis langsung dalam bahasa Indonesia, belum lewat `__()`; tidak ada folder `lang`.
- **Regenerate recovery code** belum ada (di luar brief); admin dapat mereset 2FA pengguna.
- **`/styleguide`** dan menunya terbuka untuk semua pengguna (bahkan tanpa login). Sembunyikan/hapus bila tidak diinginkan.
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
