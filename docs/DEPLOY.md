# Panduan Deploy

Berlaku untuk **VPS** dan **shared hosting**. Perintah memakai `php artisan` dari direktori proyek.
Dokumen ini tidak memuat password, kunci, atau isi `.env`; jangan menambahkannya.

## 1. Aturan yang tidak boleh dilanggar

1. **Jangan menyalin kunci dari lokal ke server.** `storage/app/keys/` dibuat ulang di setiap environment.
2. **Jangan menyertakan `.env` dan `storage/app/keys/` di paket deploy atau backup.** Kunci tidak portabel:
   data terenkripsi (upload, backup `.env`, arsip backup database) tidak bisa dibuka dengan kunci environment lain.
3. `APP_KEY` dibuat di server (`php artisan key:generate`), bukan disalin dari lokal.
4. Restore database hanya lewat CLI.
5. **Document root harus `public/`.** Jika root salah, `/.env` atau `/composer.json` bisa terunduh
   (go-live checklist memeriksanya).

## 2. Menyiapkan paket (di mesin lokal)

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

Sertakan `vendor/` dan `public/build/` (hasil build) dalam paket bila server tidak punya Composer/Node.
**Kecualikan** dari paket:

| Jalur | Alasan |
|---|---|
| `.env`, `.env.*` | berisi rahasia lokal |
| `storage/app/keys/` | kunci enkripsi lokal |
| `storage/app/backups/`, `storage/app/env-backups/`, `storage/app/private/` | data dan backup lokal |
| `storage/logs/*`, `storage/framework/cache`, `storage/framework/sessions`, `storage/framework/views` | sementara |
| `public/branding/` | logo milik environment itu |
| `node_modules/`, `.git/`, `tests/` | tidak diperlukan di server |

Contoh `rsync` (VPS):

```bash
rsync -az --delete \
  --exclude='.env' --exclude='.env.*' --exclude='.git' --exclude='node_modules' --exclude='tests' \
  --exclude='storage/app/keys' --exclude='storage/app/backups' --exclude='storage/app/env-backups' \
  --exclude='storage/app/private' --exclude='storage/logs' --exclude='storage/framework' \
  --exclude='public/branding' \
  ./ user@server:/var/www/app/
```

> `--delete` tidak menghapus jalur yang dikecualikan di server, sehingga `storage/app/keys` dan `public/branding`
> aman. **Jangan menambahkan `--delete-excluded`**: opsi itu akan menghapus kunci di server.

Untuk shared hosting: buat zip dengan pengecualian yang sama, unggah, lalu ekstrak.

## 3. Instalasi pertama di server

1. **Document root** ke `public/` (shared hosting: atur di panel; jika tidak bisa, arahkan domain ke folder `public`).
2. Buat `.env` di server dari `.env.example`, lalu isi minimal:
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…` (HTTPS), kredensial `DB_*`,
   `MAIL_*`, `SUPERADMIN_EMAIL`, dan **`SUPERADMIN_PASSWORD`** (wajib di production).
3. Jalankan:

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force          # role, menu, pengaturan, superadmin
php artisan backup:generate-key      # kunci backup database (hanya menampilkan fingerprint)
php artisan env-key:generate         # kunci backup .env
php artisan optimize                 # config/route/view cache (opsional)
```

   Kunci upload dibuat otomatis saat upload pertama, atau eksplisit dengan `php artisan uploads:rotate-key`.
4. **Izin tulis** untuk user web server: `storage/`, `bootstrap/cache/`, dan `public/branding/`
   (buat foldernya bila belum ada). Jika editor `.env` dipakai: file `.env` dan direktorinya juga harus writable
   (penulisan atomik memakai file sementara di direktori yang sama; bila tidak writable, jatuh ke tulis di tempat).
5. Login sebagai superadmin, ganti password (dipaksa saat login pertama), lalu **aktifkan 2FA** dari menu akun di pojok kanan atas → **Keamanan akun**.
   Untuk mewajibkan 2FA bagi role tertentu: **Keamanan → Autentikasi**. Disarankan mewajibkannya untuk
   `superadmin` (cek checklist "2FA superadmin" lulus bila semua superadmin aktif memakai 2FA).

## 4. Proses latar belakang

Aplikasi membutuhkan scheduler dan queue worker. Tanpanya: backup harian tidak jalan, backup manual menunggu terus,
rollback `.env` otomatis tidak jalan, dan checklist menampilkan heartbeat basi.

**VPS**: cron untuk scheduler dan proses worker (systemd/Supervisor).

```cron
* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
```

```ini
# Supervisor
[program:app-queue]
command=php /var/www/app/artisan queue:work --tries=1 --timeout=3600
autostart=true
autorestart=true
user=www-data
```

Muat ulang worker setelah deploy: `php artisan queue:restart`.

**Shared hosting** (tanpa proses permanen): dua cron job tiap menit.

```cron
* * * * * cd /path/ke/app && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /path/ke/app && php artisan queue:work --stop-when-empty --tries=1 --timeout=3600 >> /dev/null 2>&1
```

Tanpa `mysqldump`, backup memakai dumper PHP per-batch (lebih lambat; hati-hati dengan batas waktu eksekusi untuk
database besar). Atur `DB_MYSQLDUMP_PATH` bila `mysqldump` ada di lokasi non-standar.

### PWA (aplikasi dapat dipasang)

Aplikasi menyajikan manifest dan service worker. Agar dapat dipasang di ponsel, **situs harus memakai HTTPS** (localhost dikecualikan). Pastikan `public/sw.js` dan folder `public/pwa/` ikut dalam paket deploy, dan web server tidak menyimpan `sw.js` dalam cache lama (tambahkan `Cache-Control: no-cache` untuk berkas itu bila memakai CDN). Ubah nama dan warna lewat **Pengaturan → Umum / Tampilan**; ikon bawaan dapat diganti dengan menimpa berkas di `public/pwa/` (ukuran 192, 512, dan 512 maskable).

## 5. Setelah deploy: go-live checklist

Buka **Go-live checklist** (`/admin/checklist`) lalu tekan **Jalankan checklist**. Targetnya tidak ada status *fail*.
Yang diperiksa: versi PHP/ekstensi, izin tulis, `APP_DEBUG` mati, `APP_KEY`, HTTPS, 2FA superadmin, email seeder bawaan,
password awal, koneksi database, backup terbaru, kunci backup, heartbeat scheduler/queue, dan probe URL sensitif
(`/.env`, `/.git/config`, `/composer.json`, `/artisan`, `/storage/logs/laravel.log`, `/storage/app/keys`).
Selesaikan item manual (email uji, restore backup, rollback deploy), lalu unduh PDF sign-off.

Pengaturan yang perlu dilakukan sekali (menu **Keamanan** dan **Pengaturan**): captcha login (captcha gambar lokal; butuh ekstensi GD; sebaiknya aktif di production),
lockout, logo dan nama sistem, tema, dan notifikasi email.

## 6. Editor `.env` (opsional)

Nonaktif secara default: menu **Sistem → Konfigurasi .env** tetap tampil dan berisi petunjuk aktivasi, tetapi semua aksi menulis ditolak (404). Aktifkan dengan `ENV_EDITOR_ENABLED=true` di `.env`.
Alur: simpan → perubahan menjadi *pending* (10 menit) → **konfirmasi** dari user yang sama; tanpa konfirmasi, `env:rollback-pending`
(scheduler tiap menit) mengembalikan file otomatis. Backup terenkripsi dibuat sebelum setiap perubahan.
Yang dikunci dan tidak bisa diubah: `APP_KEY`, `APP_ENV`, `DB_CONNECTION`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE`.
Di production, konfirmasi, rollback, dan restore mewajibkan akun dengan 2FA aktif. Setelah mengubah `.env`, cache konfigurasi dihapus;
jalankan `php artisan config:cache` lagi bila Anda memakainya.

Pulihkan dari CLI bila UI tidak bisa dibuka:

```bash
php artisan env:rollback-pending --force   # batalkan perubahan yang belum dikonfirmasi
php artisan env:restore                    # pilih backup .env; --force-key-change bila APP_KEY berbeda
```

## 7. Backup dan restore database

```bash
php artisan db:backup                       # --method=auto|mysqldump|php, --queue
php artisan db:restore --latest             # atau: php artisan db:restore <nama-file>
php artisan db:backup:sync                  # daftarkan file backup yang ada di disk
```

- Di disk server arsip berformat `.sql.gz.enc` (terenkripsi). Tombol **Unduh .sql** di halaman detail backup (butuh izin `backups.download` dan password) mendekripsi lalu mengirim file `.sql` biasa yang siap diimpor; file sementara dihapus setelah terkirim dan unduhan tercatat di activity log.
- Backup harian 02:00 Asia/Jakarta; retensi 7 hari dan minimal 3 backup sukses tersisa.
- Restore hanya ke database yang dikonfigurasi, memeriksa checksum, membuat **backup pre-restore** lebih dulu,
  dan di production meminta Anda mengetik nama database.
- Arsip hanya bisa dibuka dengan `storage/app/keys/backup.key` environment yang sama. **Simpan salinan kunci itu di tempat aman
  yang terpisah dari server** (mis. password manager); tanpanya backup tidak bisa dipulihkan.

## 8. Kondisi darurat

| Masalah | Perintah |
|---|---|
| Pengguna terkunci karena gagal login | `php artisan user:unlock email@contoh.com` |
| Pengguna kehilangan perangkat 2FA | `php artisan 2fa:reset email@contoh.com` (atau ID) |
| Captcha menghalangi login (mis. gambar tidak tampil) | `php artisan captcha:disable` |
| Perubahan `.env` merusak aplikasi | `php artisan env:rollback-pending --force` atau `php artisan env:restore` |
| Mode maintenance mengunci semua orang | superadmin tetap bisa login; atau nonaktifkan di Pengaturan |
| Kunci upload perlu diganti | `php artisan uploads:rotate-key` (kunci lama tetap dipakai untuk berkas lama) |

## 9. Pembaruan aplikasi

```bash
php artisan down            # opsional
# unggah paket baru (tetap kecualikan .env, storage/app/keys, public/branding)
composer install --no-dev --optimize-autoloader   # bila dijalankan di server
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Jalankan ulang go-live checklist setelah pembaruan besar. Catatan: `php artisan db:seed` mereset daftar permission
role bawaan (`admin`, `user`, `superadmin`) ke nilai default; jangan dijalankan ulang di production tanpa sengaja
bila Anda sudah mengubahnya.
