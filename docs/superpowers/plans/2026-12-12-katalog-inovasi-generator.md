# Katalog Inovasi BAGASTA Generator Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengubah BAGASTA Generator menjadi katalog tiga tab inovasi dengan kartu berbasis database, navigasi ke web tujuan, dan CRUD langsung untuk admin.

**Architecture:** Buat model `Innovation` dan tabel `innovations` sebagai sumber data katalog. Komponen Livewire baru `InnovationIndex` menangani tab, daftar kartu aktif, serta modal CRUD bagi pemegang `generator.manage`; kartu Generator Lembur tetap berupa kartu internal statis yang mengarah ke route form lama. Route lama `generator.overtime` dan mesin DOCX tidak diubah.

**Tech Stack:** Laravel, Livewire, Eloquent, Blade, PHPUnit, Tailwind CSS, Heroicons yang sudah terpasang.

**Spec:** `docs/superpowers/specs/2026-12-12-katalog-inovasi-generator-design.md`

## Global Constraints

- Tiga kategori wajib: `internal`, `external`, `pusat`.
- URL kartu wajib berupa URL HTTP/HTTPS; tautan dibuka dengan `target="_blank"` dan `rel="noopener noreferrer"`.
- Ikon dan warna aksen memakai whitelist; nilai dari database tidak boleh disisipkan mentah sebagai class CSS atau nama komponen.
- `generator.use` untuk melihat katalog; `generator.manage` untuk CRUD dan melihat kartu nonaktif.
- Form lembur, route `generator.overtime`, dan `DocumentGeneratorService` tetap dipertahankan.
- Tidak menambah dependency atau permission baru.
- Komentar kode dan pesan commit menggunakan Bahasa Indonesia.

## Review Focus

- Pengguna biasa hanya melihat kartu aktif dan tidak dapat memanggil method CRUD melalui Livewire.
- Kartu pada tab tidak aktif tidak ikut dirender; kartu kategori lain tidak bocor ke tab aktif.
- URL non-HTTP/HTTPS, URL kosong, judul terlalu panjang, dan ikon/aksen di luar whitelist ditolak.
- Kartu Generator Lembur tetap tersedia di Inovasi Internal walaupun belum ada baris database.
- Penghapusan atau penonaktifan kartu tidak merusak kartu lain dan tidak mengubah form lembur lama.

---

### Task 1: Skema, model, dan katalog whitelist

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_create_innovations_table.php`
- Create: `app/Domain/Innovation/Models/Innovation.php`
- Create: `app/Domain/Innovation/Support/InnovationCatalog.php`
- Modify: `PRD.md`
- Test: `tests/Feature/InnovationCatalogTest.php`

**Interfaces:**
- Produces model `Innovation` dengan atribut `category`, `title`, `description`, `url`, `icon`, `accent`, `sort_order`, `is_active`.
- Produces `InnovationCatalog::categories()`, `InnovationCatalog::icons()`, `InnovationCatalog::accents()`, dan helper label jika diperlukan.
- Menetapkan nilai whitelist yang dipakai komponen dan Blade, bukan menerima class/icon bebas dari database.

- [ ] **Step 1: Tulis test gagal untuk persistence dan whitelist**

Tambahkan test yang memastikan:
1. Record dapat dibuat dengan tiga kategori valid dan atribut kartu tersimpan.
2. `InnovationCatalog` mengembalikan tepat kategori `internal`, `external`, `pusat` serta daftar ikon/aksen yang tidak kosong.
3. Nilai kategori, ikon, dan aksen di luar whitelist tidak dianggap valid oleh aturan katalog.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php`
Expected: FAIL karena tabel, model, dan kelas katalog belum tersedia.

- [ ] **Step 3: Implementasi migration, model, dan support class**

Migration membuat tabel `innovations` dengan:
- `id`;
- `category` string 20;
- `title` string 150;
- `description` nullable string 500;
- `url` string 500;
- `icon` string 60;
- `accent` string 20;
- `sort_order` integer default 0;
- `is_active` boolean default true;
- timestamps;
- index gabungan `category`, `is_active`, `sort_order`.

Model memakai guarded kosong dan cast boolean untuk `is_active`. `InnovationCatalog` menjadi satu sumber daftar kategori, label tab, ikon Heroicon yang diizinkan, dan aksen warna yang dipetakan ke class Tailwind yang aman.

Tambahkan catatan requirement secara aditif ke bagian catatan implementasi `PRD.md`: Generator kini memiliki katalog inovasi tiga tab berbasis database; kartu Generator Lembur tetap menuju form lama; CRUD memakai `generator.manage`.

- [ ] **Step 4: Jalankan test dan migrasi**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php`
Expected: PASS.

- [ ] **Step 5: Format, cek diff, dan commit**

Run: `vendor/bin/pint app/Domain/Innovation tests/Feature/InnovationCatalogTest.php`, `git diff --check`.

```bash
git add database/migrations app/Domain/Innovation tests/Feature/InnovationCatalogTest.php PRD.md
git commit -m "feat: tambahkan katalog inovasi generator"
```

---

### Task 2: Komponen Livewire katalog dan CRUD admin

**Files:**
- Create: `app/Livewire/Portal/Generator/InnovationIndex.php`
- Test: `tests/Feature/InnovationCatalogTest.php`

**Interfaces:**
- Route component: `InnovationIndex`.
- Public state: `activeTab`, `showFormModal`, `editingId`, `category`, `title`, `description`, `url`, `icon`, `accent`, `sortOrder`, `isActive`.
- Public methods: `openCreate()`, `openEdit(int $id)`, `closeForm()`, `saveInnovation()`, `toggleActive(int $id)`, `deleteInnovation(int $id)`.
- Computed data: `innovations`, `categories`, `icons`, `accents`, `canManage`.

- [ ] **Step 1: Tulis test gagal untuk akses, tab, CRUD, dan validasi**

Tambahkan test yang memastikan:
1. Pengguna dengan `generator.use` dapat melihat kartu aktif pada tab yang dipilih, tetapi tidak melihat kartu nonaktif.
2. Pengguna biasa tidak dapat membuka modal atau menjalankan `saveInnovation`, `toggleActive`, dan `deleteInnovation`.
3. Admin dengan `generator.manage` dapat membuat kartu, mengeditnya, menonaktifkan/mengaktifkan, dan menghapusnya.
4. Kartu dari kategori lain tidak tampil pada tab aktif.
5. Data dengan URL non-HTTP/HTTPS, kategori/ikon/aksen tidak valid, judul kosong/terlalu panjang ditolak.
6. `activeTab` yang tidak dikenal dikembalikan ke kategori `internal` atau ditolak secara aman.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php --filter="component|user|manager|validasi|tab"`
Expected: FAIL karena komponen belum tersedia.

- [ ] **Step 3: Implementasi komponen minimal**

`InnovationIndex` harus:
- menolak akses pada `mount()`/`render()` bila pengguna tidak memiliki `generator.use` atau `generator.manage`;
- menggunakan `InnovationCatalog` untuk memvalidasi tab, ikon, dan aksen;
- mengambil kartu berdasarkan `activeTab`, hanya aktif untuk pengguna biasa, lalu mengurutkan `sort_order` dan `id`;
- memeriksa `generator.manage` di setiap method CRUD, bukan hanya menyembunyikan tombol;
- memvalidasi URL dengan skema HTTP/HTTPS dan panjang yang ditentukan desain;
- melakukan reset form/modal dan flash message Bahasa Indonesia;
- membuat, memperbarui, mengaktifkan/nonaktifkan, dan menghapus model `Innovation` tanpa mengubah data kartu lain.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php --filter="component|user|manager|validasi|tab"`
Expected: PASS.

- [ ] **Step 5: Format dan commit**

Run: `vendor/bin/pint app/Livewire/Portal/Generator/InnovationIndex.php tests/Feature/InnovationCatalogTest.php`, `git diff --check`.

```bash
git add app/Livewire/Portal/Generator/InnovationIndex.php tests/Feature/InnovationCatalogTest.php
git commit -m "feat: tambahkan pengelolaan kartu inovasi"
```

---

### Task 3: Tampilan katalog tiga tab, kartu, modal, dan kartu Generator Lembur

**Files:**
- Create: `resources/views/livewire/portal/generator/innovation-index.blade.php`
- Modify: `tests/Feature/InnovationCatalogTest.php`

**Interfaces:**
- Consumes `InnovationIndex` state, computed properties, and CRUD methods dari Task 2.
- Produces route-facing UI dengan label tiga tab, kartu inovasi, tombol Buka Inovasi, kontrol admin, dan modal form.

- [ ] **Step 1: Tulis test view gagal**

Tambahkan assertion Livewire yang memastikan:
- teks `Inovasi Internal`, `Inovasi Eksternal`, dan `Inovasi Pusat` tersedia;
- kartu database menampilkan judul, deskripsi, dan tombol/tautan tujuan;
- URL menggunakan `target="_blank"` dan `rel="noopener noreferrer"`;
- kartu Generator Lembur dan tautan ke route `generator.overtime` muncul pada tab Internal;
- pengguna biasa tidak melihat tombol `Tambah Inovasi`, `Edit`, `Nonaktifkan`, atau `Hapus`;
- admin melihat kontrol pengelolaan.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php --filter="view|tampilan|kartu"`
Expected: FAIL karena Blade katalog belum dibuat.

- [ ] **Step 3: Implementasi Blade**

Buat tampilan dengan:
- header BAGASTA Generator dan deskripsi singkat;
- tab keyboard-friendly menggunakan `wire:click="selectTab(...)"` atau state tab yang setara, dengan penanda tab aktif;
- grid kartu responsif yang memakai hanya class aksen hasil whitelist support class;
- ikon Heroicon dari daftar aman, bukan nama komponen mentah dari input database;
- seluruh permukaan kartu dapat diklik atau memiliki CTA yang jelas menuju URL eksternal;
- kartu internal statis Generator Lembur yang mengarah ke `route('generator.overtime')`;
- empty state per tab;
- kontrol admin hanya bila `$canManage`;
- modal tambah/edit dengan field kategori, judul, deskripsi, URL, ikon, aksen, urutan, dan status aktif serta pesan validasi.

- [ ] **Step 4: Jalankan test dan cek rendering**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php`, `php artisan view:cache`.
Expected: semua test katalog lulus dan kompilasi Blade berhasil.

- [ ] **Step 5: Format dan commit**

Run: `vendor/bin/pint app/Livewire/Portal/Generator/InnovationIndex.php tests/Feature/InnovationCatalogTest.php`, `git diff --check`.

```bash
git add resources/views/livewire/portal/generator/innovation-index.blade.php tests/Feature/InnovationCatalogTest.php
git commit -m "feat: tampilkan katalog inovasi tiga tab"
```

---

### Task 4: Route, sidebar, judul form lama, dan verifikasi integrasi

**Files:**
- Modify: `routes/web.php`
- Modify: `resources/views/components/layouts/portal.blade.php`
- Modify: `app/Livewire/Portal/Generator/OvertimeReportGenerator.php`
- Modify: `tests/Feature/PortalModulesGroupBTest.php` atau test route terkait
- Modify: `PRD.md` bila catatan integrasi belum tercakup

**Interfaces:**
- Produces named route `generator.index` menuju `InnovationIndex`.
- Mempertahankan named route `generator.overtime` menuju `OvertimeReportGenerator`.

- [ ] **Step 1: Tulis test gagal untuk route dan navigasi**

Tambahkan test yang memastikan:
1. `route('generator.index')` tersedia dan pengguna berpermission `generator.use` dapat mengaksesnya.
2. Sidebar menampilkan tautan BAGASTA Generator ke `generator.index`.
3. Route `generator.overtime` tetap tersedia dan masih dapat diakses pengguna `generator.use`.
4. Judul form lama menjadi `Generator Lembur` agar jelas bahwa itu halaman tujuan kartu, tanpa mengubah proses generate.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php tests/Feature/PortalModulesGroupBTest.php --filter="generator"`
Expected: FAIL karena route katalog belum terhubung dan sidebar masih menunjuk route lama.

- [ ] **Step 3: Implementasi integrasi**

Tambahkan import dan route `generator.index` sebelum route `generator.overtime`. Ubah sidebar BAGASTA Generator agar menuju katalog. Pertahankan route form lama sebagai route terpisah yang dipakai kartu internal. Ubah hanya title/layout label form lama bila perlu; jangan mengubah validation atau service DOCX.

- [ ] **Step 4: Jalankan test integrasi**

Run: `php artisan test tests/Feature/InnovationCatalogTest.php tests/Feature/PortalModulesGroupBTest.php`
Expected: PASS.

- [ ] **Step 5: Verifikasi penuh**

Run: `php artisan test`, `vendor/bin/pint`, `npm run build`, `git diff --check`.
Expected: seluruh test lulus, Pint lulus, build Vite lulus, dan tidak ada whitespace error.

- [ ] **Step 6: Commit integrasi**

```bash
git add routes/web.php resources/views/components/layouts/portal.blade.php app/Livewire/Portal/Generator/OvertimeReportGenerator.php tests/Feature/InnovationCatalogTest.php tests/Feature/PortalModulesGroupBTest.php PRD.md
git commit -m "feat: arahkan generator ke katalog inovasi"
```

---

## Final Verification and Delivery

Setelah seluruh task selesai:

- [ ] Jalankan test penuh, Pint, build, dan `git diff --check`.
- [ ] Pastikan tidak ada `console.log`, debug code, credential, atau URL rahasia.
- [ ] Periksa `git status` dan pastikan hanya file yang disengaja berubah; dokumentasi untracked lama tidak boleh dihapus.
- [ ] Untuk perubahan fitur ini, buat backup sebelum deploy dan deploy migration + kode + asset sesuai `DEPLOYMENT.md`.
- [ ] Verifikasi `/generator`/route katalog, `/generator/lembur`, status HTTP, dan satu kartu eksternal di produksi.
- [ ] Commit granular sudah dibuat per task; push ke `main` hanya setelah semua verifikasi lulus.
