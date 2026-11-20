# Integrasi Data SIMPEG melalui Playwright Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengambil allowlist data SIMPEG menggunakan otomasi browser Playwright, mengirimkannya ke API BAGASTA, menerapkan record valid pada data pegawai, dan menyediakan hasil gagal untuk pemeriksaan Admin Kepegawaian.

**Architecture:** Proses Node.js terpisah memakai Playwright untuk membaca halaman SIMPEG yang diizinkan dan menormalisasi field allowlist; proses itu mengirim batch JSON melalui HTTPS ke endpoint stateless BAGASTA. Endpoint memakai middleware token khusus, memvalidasi batch dan baris secara terpisah, lalu memanggil action sinkronisasi berdasarkan NIP. Catat ringkasan run dan alasan error tanpa menyimpan payload mentah atau rahasia; halaman Kepegawaian menampilkan hasil kepada pengguna dengan permission `pegawai.manage`.

**Tech Stack:** Laravel 13, PHP, Eloquent, MySQL, Blade/Livewire, Node.js, Playwright, test PHP dan Node bawaan. Dependency Playwright disetujui pengguna; tidak menambah dependency lain.

**Spec:** `docs/superpowers/specs/2026-11-20-integrasi-data-simpeg-design.md`

## Global Constraints

- Scraper Playwright mengirim batch data melalui HTTPS ke API khusus BAGASTA.
- BAGASTA memvalidasi setiap data dan mencocokkan pegawai berdasarkan NIP.
- Data yang valid langsung memperbarui data pegawai terkait.
- Data yang gagal validasi tidak diterapkan; hasil dan alasannya tersedia bagi admin untuk diperiksa.
- Setiap proses impor mencatat waktu, ringkasan jumlah berhasil/gagal, dan sumber proses. Hindari menyimpan rahasia atau data sensitif yang tidak diperlukan pada log.
- Kiriman tidak otomatis menghapus atau menonaktifkan pegawai yang tidak muncul. Perubahan status pegawai memerlukan aturan eksplisit dan pemeriksaan tersendiri.
- Kredensial SIMPEG dan token integrasi disimpan di environment/secret store, bukan di kode/chat. Scraper tidak menyimpan state autentikasi secara permanen dan tidak mendapat akses langsung ke database.
- Allowlist awal: NIP, nama, status kepegawaian, unit/tim, jabatan, pangkat/golongan, TMT pangkat, tanggal KGB berikutnya, dan perkiraan pensiun. NIK, alamat, rekening, dan field sensitif lain yang tidak diperlukan dikecualikan.
- URL SIMPEG, alur login, field DOM, serta format data harus diverifikasi sebelum selector browser dibuat.
- Retry untuk batch yang sama tidak boleh membuat duplikasi.

## Review Focus

- Token hilang/salah atau endpoint dipanggil dari request web biasa → ditolak tanpa mengungkap detail kredensial.
- NIP tidak dikenal atau field/tanggal tidak valid → baris ditahan dan pegawai tidak berubah.
- Batch dikirim ulang → tidak ada duplikasi atau penerapan ganda yang mengubah hasil.
- Field sensitif/tidak disetujui atau pegawai tidak muncul pada snapshot → tidak ditulis, dihapus, atau dinonaktifkan.
- Pengguna tanpa `pegawai.manage` mencoba melihat detail kegagalan → ditolak.

---

## Peta File

- Buat `routes/api.php` dan daftarkan route API pada `bootstrap/app.php`.
- Buat middleware `app/Http/Middleware/AuthenticateSimpegIntegration.php` untuk autentikasi bearer token.
- Buat action `app/Domain/Employee/Actions/ImportSimpegBatchAction.php` sebagai satu-satunya jalur pemetaan dan pembaruan data pegawai.
- Buat model dan migration `SimpegImport` serta `SimpegImportIssue` untuk audit proses dan baris yang perlu ditinjau.
- Buat controller `app/Http/Controllers/Api/SimpegImportController.php` sebagai adapter request/response, tanpa logika sinkronisasi.
- Tambahkan konfigurasi integrasi di `config/services.php` dan dokumentasikan nama variabel di `.env.example`.
- Buat proses terpisah `scripts/simpeg/scrape.mjs` untuk ekstraksi Playwright dan normalisasi allowlist; rahasia hanya dari environment.
- Perluas `app/Livewire/Portal/Employee/EmployeeDirectory.php` dan view direktori untuk menampilkan tanggal penting yang tersedia dan ringkasan/baris impor bermasalah khusus Admin Kepegawaian.
- Buat `tests/Feature/SimpegImportApiTest.php`, `tests/Feature/SimpegImportReviewTest.php`, dan test unit/action sesuai pola test repo.
- Tambahkan dokumentasi kontrak payload dan operasi di `docs/`.

## Task 1: Tetapkan kontrak payload dan batas scraping

**Files:**
- Modify: `docs/superpowers/specs/2026-11-20-integrasi-data-simpeg-design.md`
- Create: `docs/integrations/simpeg-playwright-contract.md`

**Interfaces:**
- Menghasilkan kontrak JSON berisi `batch_id` unik dan array records.
- Field record yang disetujui: `nip`, `name`, `employment_status`, `team`, `position`, `rank`, `grade`, `rank_start_date`, `next_salary_review_date`, dan `retirement_date`.
- Field relasi (`team`, `position`, `rank`, `grade`) berupa label/kode resmi SIMPEG yang harus dicocokkan dengan master BAGASTA; nilai yang tidak dikenal menjadi issue dan tidak membuat master otomatis.

- [ ] **Step 1: Tetapkan kontrak canonical** dari allowlist yang telah disetujui dan tandai field mana yang memetakan ke kolom `employees`/master yang sudah ada serta mana yang memerlukan perubahan skema.
- [ ] **Step 2: Catat kebutuhan URL dasar, struktur halaman, dan izin otomasi SIMPEG** sebagai prasyarat Task 5; login diberikan kemudian melalui secret store/runtime, bukan chat atau source control.
- [ ] **Step 3: Tetapkan kontrak respons dan retry**: respons mengandung `import_id`, jumlah berhasil/gagal, serta status; `batch_id` yang sama dikenali sebagai pengiriman ulang.
- [ ] **Step 4: Jalankan review kontrak** dan pastikan tidak ada credential atau field pribadi yang tidak diperlukan di dokumen.

**Gerbang:** Endpoint dan model BAGASTA dapat dibangun memakai kontrak canonical di atas. Task 5 menunggu URL, struktur halaman, dan akses resmi. Jangan membuat selector login/DOM Playwright atau menjalankan scraper nyata sebelum semua prasyarat tersebut tersedia. Tambahkan migration hanya untuk field yang disetujui dan belum tersedia.

## Task 2: Tambahkan pencatatan impor dan baris bermasalah

**Files:**
- Create: `database/migrations/*_create_simpeg_imports_table.php`
- Create: `database/migrations/*_create_simpeg_import_issues_table.php`
- Create: `app/Domain/Employee/Models/SimpegImport.php`
- Create: `app/Domain/Employee/Models/SimpegImportIssue.php`
- Test: `tests/Feature/SimpegImportPersistenceTest.php`

**Interfaces:**
- `SimpegImport` menyimpan `batch_id` unik, waktu mulai/selesai, status, jumlah total/berhasil/gagal.
- `SimpegImportIssue` menyimpan relasi import, NIP jika tersedia, kode/alasan validasi, dan hanya nilai allowlist minimum yang dibutuhkan untuk pemeriksaan.
- Hubungan: `SimpegImport::issues(): HasMany`; `SimpegImportIssue::import(): BelongsTo`.

- [ ] **Step 1: Tulis test gagal** untuk batch ID unik, relasi issue, summary counts, serta pembatasan akses query yang akan dipakai admin.
- [ ] **Step 2: Jalankan test** dan pastikan gagal karena model/skema belum tersedia.
- [ ] **Step 3: Buat migration dan model** dengan indeks pada `batch_id`, `nip`, `status`, serta foreign key yang sesuai; jangan menyimpan bearer token atau keseluruhan payload mentah.
- [ ] **Step 4: Jalankan test persistence** dan pastikan semua assertions lulus.
- [ ] **Step 5: Commit** sebagai `feat: catat proses impor data SIMPEG`.

## Task 3: Implementasikan action sinkronisasi per batch

**Files:**
- Create: `app/Domain/Employee/Actions/ImportSimpegBatchAction.php`
- Modify: migration/model pegawai hanya jika Task 1 menyetujui field tambahan
- Test: `tests/Feature/SimpegBatchImportActionTest.php`

**Interfaces:**
- `ImportSimpegBatchAction::handle(string $batchId, array $records): SimpegImport`
- Action memetakan hanya field allowlist dari kontrak Task 1, mencari pegawai dengan NIP, memperbarui pegawai yang cocok, dan membuat issue untuk NIP tidak dikenal atau baris invalid.

- [ ] **Step 1: Tulis test gagal** untuk pembaruan pegawai valid berdasarkan NIP, baris invalid tidak mengubah pegawai, NIP tak dikenal menjadi issue (bukan pegawai baru), serta snapshot tidak menghapus/menonaktifkan pegawai yang absen.
- [ ] **Step 2: Tulis test gagal** untuk batch ID yang telah tercatat: pemanggilan ulang mengembalikan hasil import yang sama dan tidak membuat run/issue ganda.
- [ ] **Step 3: Jalankan test** dan pastikan gagal sebelum action tersedia.
- [ ] **Step 4: Implementasikan action** dalam satu transaksi batch; validasi issue per baris agar satu data invalid tidak membatalkan baris valid lain, sementara kegagalan database menggagalkan seluruh batch sehingga retry idempotent aman. Simpan alasan error yang aman dan spesifik.
- [ ] **Step 5: Jalankan test action** dan pastikan lulus.
- [ ] **Step 6: Commit** sebagai `feat: sinkronkan record SIMPEG berdasarkan NIP`.

## Task 4: Sediakan API push yang terautentikasi

**Files:**
- Create: `routes/api.php`
- Modify: `bootstrap/app.php`
- Create: `app/Http/Middleware/AuthenticateSimpegIntegration.php`
- Create: `app/Http/Controllers/Api/SimpegImportController.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Test: `tests/Feature/SimpegImportApiTest.php`

**Interfaces:**
- `POST /api/integrations/simpeg/imports` menerima JSON sesuai kontrak Task 1.
- Middleware memverifikasi `Authorization: Bearer <token>` terhadap `services.simpeg.token`; nilai token wajib tersedia di environment dan tidak pernah dikembalikan/logged.
- Controller memvalidasi bentuk batch dan mendelegasikan ke `ImportSimpegBatchAction::handle()`.
- Respons sukses `200` setelah proses sinkronisasi selesai berisi `import_id`, `batch_id`, status, dan ringkasan counts; batch duplikat merespons hasil import yang ada tanpa mengulang perubahan.

- [ ] **Step 1: Tulis test gagal** untuk token valid, token hilang/salah, JSON malformed, payload di luar schema/limit, request tanpa session web, serta response aman.
- [ ] **Step 2: Jalankan test** dan pastikan endpoint belum tersedia atau gagal sesuai ekspektasi.
- [ ] **Step 3: Tambahkan route API stateless**, middleware bearer-token dengan perbandingan aman, dan konfigurasi token environment.
- [ ] **Step 4: Implementasikan controller tipis** yang memvalidasi struktur batch, menerapkan rate limit, dan memanggil action Task 3.
- [ ] **Step 5: Jalankan test API** dan pastikan semua status code serta respons sesuai kontrak.
- [ ] **Step 6: Commit** sebagai `feat: sediakan API impor SIMPEG terautentikasi`.

## Task 5: Buat proses ekstraksi Playwright

**Files:**
- Create: `scripts/simpeg/scrape.mjs`
- Create: `scripts/simpeg/normalize.mjs`
- Test: `scripts/simpeg/normalize.test.mjs`

**Interfaces:**
- Normalizer menerima record DOM hasil ekstraksi dan mengeluarkan hanya allowlist canonical Task 1.
- Scraper menerima URL dan secret runtime dari environment; mengirim `batch_id` dan records ke endpoint BAGASTA melalui HTTPS.
- Selector halaman hanya ditetapkan dari halaman SIMPEG nyata yang diberikan/diotorisasi, bukan ditebak.

- [ ] **Step 1: Tulis test Node gagal** untuk normalisasi field allowlist, format tanggal, penghilangan field sensitif, dan data kosong.
- [ ] **Step 2: Jalankan test** dan pastikan gagal karena normalizer belum dibuat.
- [ ] **Step 3: Implementasikan normalizer** berdasarkan field canonical Task 1; jangan menghapus/menyamakan data yang tidak hadir menjadi nilai kosong. Gunakan Playwright yang sudah tersedia di dependency `@playwright/test`; jangan menambah package baru.
- [ ] **Step 4: Jalankan test normalizer** dan pastikan lulus.
- [ ] **Step 5: Setelah URL dan struktur halaman tersedia, implementasikan login, navigasi, pagination, ekstraksi, dan pengiriman HTTPS menggunakan Playwright; rahasia dibaca dari environment dan browser state tidak dipersistenkan.**
- [ ] **Step 6: Jalankan uji scraper dengan akun uji yang diotorisasi; verifikasi jumlah record dan bahwa payload tidak memuat field di luar allowlist.**
- [ ] **Step 7: Commit** sebagai `feat: ambil data SIMPEG dengan Playwright`.

**Gerbang:** Langkah 5–6 menunggu URL dan akses autentikasi yang disiapkan pengguna. Jangan meminta atau mencatat password di chat.

## Task 6: Tampilkan tanggal penting dan hasil validasi untuk admin

**Files:**
- Modify: `app/Livewire/Portal/Employee/EmployeeDirectory.php`
- Modify: `resources/views/livewire/portal/employee/employee-directory.blade.php`
- Test: `tests/Feature/SimpegImportReviewTest.php`

**Interfaces:**
- Pengguna dengan `pegawai.manage` dapat melihat riwayat batch dan baris bermasalah beserta alasan validasi.
- Pengguna tanpa permission tersebut tidak menerima data impor/issue.
- Direktori menampilkan field tanggal penting yang telah dipetakan dan disetujui pada Task 1; tanggal ditampilkan apa adanya, tanpa membuat aturan kelayakan pangkat/KGB baru.

- [ ] **Step 1: Tulis test gagal** untuk akses admin, penolakan pengguna biasa, ringkasan impor, daftar issue, dan tampilan tanggal penting.
- [ ] **Step 2: Jalankan test** dan pastikan gagal sebelum perubahan UI.
- [ ] **Step 3: Tambahkan query terpaginasikan dan tampilan** dengan proteksi permission pada server-side; jangan mengandalkan penyembunyian elemen UI sebagai authorization.
- [ ] **Step 4: Jalankan test review UI** dan pastikan lulus.
- [ ] **Step 5: Commit** sebagai `feat: tampilkan hasil impor SIMPEG di kepegawaian`.

## Task 7: Dokumentasikan operasi dan verifikasi keseluruhan

**Files:**
- Modify: `docs/integrations/simpeg-playwright-contract.md`
- Modify: `PRD.md`
- Test: seluruh suite

- [ ] **Step 1: Dokumentasikan setup** token environment, endpoint, contoh request tanpa data pribadi, response, retry, dan cara admin memeriksa issue.
- [ ] **Step 2: Pastikan PRD** memuat keputusan Playwright, allowlist awal, dan batasan yang disetujui (bagian 9.6).
- [ ] **Step 3: Jalankan `php artisan test`** dan pastikan seluruh test lulus.
- [ ] **Step 4: Jalankan `npm run build`** dan pastikan build sukses; catat warning yang sudah ada tanpa menambah warning baru.
- [ ] **Step 5: Periksa diff, secret, logging, dan status git**; pastikan tidak ada token/data pribadi pada kode atau log serta tidak ada artefak debug.
- [ ] **Step 6: Commit dokumentasi dan hasil verifikasi** sebagai `docs: dokumentasikan integrasi SIMPEG Playwright`.

**Catatan pelaksanaan:** Task 5 normalizer dapat dikerjakan dari kontrak canonical. Bagian login, selector halaman, pagination, dan uji end-to-end scraper tetap tertunda sampai pengguna memberikan URL/halaman sumber dan menyiapkan akses resmi melalui secret runtime; jangan mengarang selector atau credential.

## Cakupan yang tidak diasumsikan

- Sinkronisasi langsung ke database.
- Penghapusan atau penonaktifan otomatis berdasarkan ketidakhadiran pegawai di batch.
- Perhitungan tanggal eligibility kenaikan pangkat/KGB yang tidak dikirim SIMPEG atau belum memiliki aturan resmi.
- Selector dan login situs SIMPEG sebelum URL/halaman serta akses resmi tersedia.
