# Deployment BAGASTA — Produksi `bagasta.web.id`

Dokumen ini mencatat bentuk deployment yang benar-benar dipakai di hosting Rumahweb (cPanel + LiteSpeed) per 8 Desember 2026. Jangan menyimpan password/secret di dokumen ini; semua kredensial hanya ada di file `.env` server (mode 600).

## Ringkasan Server

| Item | Nilai |
| --- | --- |
| Host / IP | `bagasta.web.id` / `203.175.8.148` |
| Hostname cPanel | `lubukraya.iixcp.rumahweb.net` |
| SSH | user `baga7755`, port `2223` (`ssh -p 2223 baga7755@203.175.8.148`) |
| Home | `/home/baga7755` |
| PHP | `8.4.28` (`/usr/local/bin/php`) |
| Web server | LiteSpeed |
| Database | MariaDB `10.11`, DB & user `baga7755_bagasta` |
| Disk | ±194 GB bebas |

## Struktur Direktori

```text
/home/baga7755/
├── bagasta/                     # root aplikasi Laravel (di luar docroot)
│   ├── .env                     # mode 600, hanya di server
│   ├── public/                  # docroot sebenarnya
│   │   ├── index.php
│   │   ├── .htaccess            # paksa HTTPS + security header
│   │   ├── php.ini, .user.ini   # hasil salinan dari docroot lama
│   │   ├── .well-known/         # validasi SSL
│   │   └── storage -> ../storage/app/public
│   ├── storage/
│   └── vendor/                  # hasil upload lokal (server tanpa proc_open)
├── public_html -> /home/baga7755/bagasta/public   # symlink docroot
├── public_html.bak.20261208     # backup docroot placeholder lama
├── www -> public_html
├── backups/                     # db-YYYYmmdd.sql.gz, storage-YYYYmmdd.tar.gz
├── bin/backup-bagasta.sh        # skrip backup (mode 700)
└── .my.cnf                      # kredensial mysqldump (mode 600)
```

## Catatan Penting: `proc_open` Diblokir

`disable_functions` di PHP CLI server memblokir `proc_open`, `exec`, `shell_exec`, `symlink`, dll. Akibatnya:

- `composer install` **tidak bisa** dijalankan di server (skrip Composer butuh `proc_open`).
- `php artisan storage:link` tidak bisa; symlink dibuat manual dengan `ln -s`.
- `php artisan about` gagal; ini normal, bukan masalah aplikasi.

Karena itu `vendor/` dibangun di lokal lalu diunggah:

```powershell
# di lokal
mkdir temp; copy composer.json,composer.lock temp\; cd temp
composer install --no-dev --optimize-autoloader --no-scripts
tar -czf prod-vendor.tar.gz vendor
scp -P 2223 prod-vendor.tar.gz baga7755@203.175.8.148:/tmp/
```

```bash
# di server
tar -xzf /tmp/prod-vendor.tar.gz -C /home/baga7755/bagasta
php artisan package:discover
```

## Variabel `.env` Produksi

Nilai non-rahasia yang dipakai: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://bagasta.web.id`, `APP_TIMEZONE=Asia/Jakarta`, `LOG_LEVEL=warning`, `DB_CONNECTION=mysql`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `SESSION_SECURE_COOKIE=true`, `BCRYPT_ROUNDS=12`, `MAIL_MAILER=log`.

`QUEUE_CONNECTION=sync` dipilih karena belum ada job `ShouldQueue`; file privat disajikan lewat controller (`Storage::disk('local')`), jadi `public/storage` publik tidak wajib.

## Cron Aktif

```cron
* * * * * /usr/local/bin/php /home/baga7755/bagasta/artisan schedule:run >> /home/baga7755/bagasta/storage/logs/scheduler.log 2>&1
0 2 * * * /bin/bash /home/baga7755/bin/backup-bagasta.sh >> /home/baga7755/backups/backup.log 2>&1
0 3 * * 0 /bin/bash /home/baga7755/bin/backup-bagasta.sh weekly >> /home/baga7755/backups/backup.log 2>&1
```

Retensi: backup DB 14 hari, backup `storage/app` 28 hari.

## Data Awal Produksi

1. `RbacSeeder`, `PortalMasterDataSeeder`, `ModuleFolderSeeder` — role/permission, kategori arsip & helpdesk, folder modul.
2. `EmployeeMei2026Seeder` — pegawai dari `Daftar_Pegawai_KONDISI_MEI_2026.xlsx`. File ini **tidak** memuat kolom `JK`, `Tgl.Lahir`, dan `Username`, sehingga `gender`, `education`, `birth_date` masih kosong.
3. `ImportSimpegXlsAction` dengan `Daftar Pegawai_20261129153307.xls` (ekspor resmi SIMPEG, punya kolom `JK`, `Pend.(SK)`, `Tgl.Lahir`, `Username`). Langkah ini wajib agar dashboard kepegawaian (komposisi gender, tingkat pendidikan, usia, masa kerja, pensiun, KGB) terisi. Jalankan lewat menu impor SIMPEG di aplikasi atau:

   ```bash
   cd ~/bagasta
   php artisan tinker --execute='$i = (new App\Domain\Employee\Actions\ImportSimpegXlsAction)->handle(base_path("Daftar Pegawai_20261129153307.xls")); echo $i->status." updated=".$i->updated_records;'
   ```

   Impor bersifat idempotent: mencocokkan NIP 18 digit dan hanya memperbarui field yang ada di berkas.

**Celah data yang diketahui:** pegawai `199902222025211017` (Joni Saputra Hasibuan, PPPK) belum ada di ekspor SIMPEG terakhir, jadi `gender`/`education`/`birth_date` masih kosong dan tidak ikut dihitung pada grafik gender/pendidikan. Perlu dilengkapi manual dari panel admin atau dari ekspor SIMPEG terbaru.

## Prosedur Update Aplikasi

1. Build aset di lokal: `npm run build`.
2. Kirim file yang berubah (jangan pernah mengirim `.env`).
3. Di server:
   ```bash
   cd /home/baga7755/bagasta
   php artisan migrate --force
   php artisan files:backfill-source
   php artisan optimize:clear && php artisan optimize
   ```
   `files:backfill-source` hanya perlu sekali setelah rilis Pusat Berkas; perintah ini idempoten dan hanya mengisi berkas yang belum punya `source_module`.
4. Jika `composer.lock` berubah: bangun ulang `vendor/` lokal lalu unggah ulang (lihat bagian `proc_open`).
5. **Jangan pernah mengunggah `bootstrap/cache/*.php` dari lokal.** Cache config/packages hasil build lokal bisa mereferensikan paket dev (mis. `laravel/boost`) yang tidak ada di `vendor` produksi dan membuat situs gagal total. Hapus dulu di server sebelum menjalankan artisan bila terlanjur terunggah:
   ```bash
   rm -f bootstrap/cache/config.php bootstrap/cache/packages.php bootstrap/cache/services.php
   ```
6. Selalu buat backup sebelum ekstrak kode:
   ```bash
   cd /home/baga7755/backups
   mysqldump --defaults-file=/home/baga7755/.my.cnf --single-transaction --quick baga7755_bagasta | gzip > db-pre-<rilis>.sql.gz
   tar -czf code-pre-<rilis>.tar.gz -C /home/baga7755/bagasta app resources routes config bootstrap public database composer.json composer.lock artisan
   ```

## Dengan Paksa HTTPS

`public/.htaccess` memuat redirect 301 HTTP → HTTPS plus header `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security`.

## Status Checklist Go-Live

| Item | Status |
| --- | --- |
| Production `.env` benar | Selesai |
| HTTPS aktif (Let's Encrypt, berlaku s/d 2 Mar 2027) | Selesai |
| Debug off | Selesai |
| Queue worker | Tidak perlu (`sync`) |
| Scheduler aktif | Selesai (belum ada task terjadwal di aplikasi) |
| Database migrated (60 migrasi) | Selesai |
| Role/permission diverifikasi (11 role, 36 permission) | Selesai |
| Super admin account aman (password acak, wajib diganti) | Selesai |
| Backup aktif | Selesai (dump DB & storage tervalidasi) |
| Restore test penuh | Belum — perlu uji restore ke database sementara |
| Upload/download file | Storage `local` lolos uji tulis/baca |
| Word generator (4 jenis dokumen) | Selesai — 4/4 valid |
| Export Word kinerja, dashboard keuangan, mobile test | Manual user |
| Audit log berjalan | Selesai (`auth.login`, `auth.login_failed`) |
| User guide singkat | Belum |

## Batas Unggah PHP (Wajib untuk Dokumen 25 MB)

Validasi form folder dokumen dan aturan unggah sementara Livewire (`config/livewire.php`) menerima berkas hingga **25 MB per berkas**. Karena itu PHP produksi wajib memakai minimal:

```ini
upload_max_filesize = 30M
post_max_size = 40M
```

Tanpa itu, nilai default hosting (10 MB) membuat LiteSpeed menolak unggahan berkas di atas 10 MB dengan **HTTP 413** sebelum Laravel/Livewire sempat menampilkan validasi aplikasi.

Cara mengatur di cPanel + LiteSpeed:

1. Buka **cPanel → Software → MultiPHP INI Editor**, pilih domain `bagasta.web.id` / Home Directory, lalu ubah **upload_max_filesize** menjadi `30M` dan **post_max_size** menjadi `40M` (atau minta penyedia hosting mengubahnya). cPanel menulis direktif ke `public/php.ini`, `public/.user.ini`, dan `public/.htaccess`.
2. Pada server ini (LiteSpeed SAPI, PHP 8.4), pengujian 17 Desember 2026 membuktikan bahwa `.user.ini` dan `php.ini` docroot belum mengubah nilai web, sedangkan `php_value` di `public/.htaccess` langsung berlaku. Karena itu blok berikut dipertahankan di `public/.htaccess` dan sudah ikut di repo:
   ```apache
   # Batas unggah dokumen modul (diselaraskan dengan config/livewire.php)
   <IfModule litespeed_module>
       php_value upload_max_filesize 30M
       php_value post_max_size 40M
   </IfModule>
   ```
3. Pastikan `max_file_uploads` minimal 20 (produksi: 20) agar sesuai batas 20 berkas per unggahan Livewire.
4. Verifikasi dari PHP web (mis. skrip sementara yang segera dihapus) bahwa `upload_max_filesize=30M` dan `post_max_size=40M`, lalu uji unggah multipart >10 MiB (mis. 15 MiB) harus mengembalikan HTTP 200 tanpa 413. Nilai CLI (`php -r`) bisa berbeda dari web server, jadi jangan hanya mengandalkan CLI. Bila cPanel/LiteSpeed menimpa `.htaccess` saat perubahan handler, tambahkan kembali blok di atas.

Catatan: beberapa berkas yang dipilih sekaligus dikirim Livewire dalam satu request; bila totalnya melebihi `post_max_size`, pengguna akan melihat pesan gagal unggah berbahasa Indonesia dan perlu mengunggah dalam kelompok lebih kecil.
