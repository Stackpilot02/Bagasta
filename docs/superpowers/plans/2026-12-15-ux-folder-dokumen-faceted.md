# UX Folder Dokumen Faceted Navigation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengubah tab Folder Dokumen menjadi tampilan dokumen-first dengan panel facet (folder, tahun, pegawai, tipe, pengunggah) tanpa menghilangkan struktur folder, CRUD folder, dan aturan tag monitoring.

**Architecture:** Logika query/facet dipisahkan ke service domain `ModuleDocumentBrowser` yang mengembalikan daftar dokumen terpaginasi + data facet + peta path folder. Komponen Livewire `ModuleFolderManager` memegang state filter/mode dan memanggil service; Blade menampilkan mode Dokumen (default) dan mode Kelola Folder.

**Tech Stack:** Laravel 13, Livewire 4, Spatie Permission 8, Tailwind CSS 4, PHPUnit 12.5.

**Spec:** `docs/superpowers/specs/2026-12-15-ux-folder-dokumen-faceted-design.md`

## Global Constraints

- Tidak ada migrasi skema, seeder baru, permission baru, atau dependency/library baru.
- Tidak mengubah menu/tab lain; menu Arsip (`hide-folders`) tidak berubah.
- Semua komentar kode dan pesan commit Bahasa Indonesia.
- Otorisasi server tetap: `ModuleFolder::userCanView/userCanManage`; method pengelolaan tetap `abort_unless($this->canManage, 403)`.
- Perilaku lama wajib lulus tanpa melemahkan test: CRUD folder, upload/tautan, download/cleanup, edit metadata tanpa mengganti berkas, tag monitoring (pegawai/tahun/bulan) dan `MonitoringDocumentTaggingTest`.
- Facet tunggal per kelompok; semua filter digabung AND; pencarian lintas folder.
- Mode kelola memakai `currentFolderId` yang sama dengan filter folder; nama folder kosong tetap dirender di DOM dalam `<details>` terlipat "Folder tanpa dokumen (n)".
- Kerjakan di branch `feat/ux-folder-dokumen-faceted`; jangan push ke `main` sebelum review/persetujuan user. PRD diperbarui aditif di task akhir.
- Sebelum push/commit akhir: `php artisan test` penuh dan `npm run build` sukses.

## Review Focus

- Folder induk tanpa dokumen langsung tetapi punya dokumen di subfolder: harus muncul di pohon dan count subtree menghitung dokumen anak.
- Opsi facet yang sedang terpilih tetap tampil walau count 0 karena filter lain; pengguna bisa melepasnya.
- Pencarian `%` atau `_` diperlakukan sebagai literal, bukan wildcard SQL yang mencocokkan semua dokumen.
- Upload dari mode Dokumen tanpa folder terpilih tidak boleh diam-diam masuk folder pertama; `targetFolderId` null dan validasi menolak.
- Pengguna tanpa `canManage` tidak bisa masuk mode kelola lewat method Livewire langsung.
- Perubahan filter/pencarian/urutan mereset halaman pagination ke 1.

---

### Task 1: Service `ModuleDocumentBrowser`

**Files:**
- Create: `app/Domain/Shared/Services/ModuleDocumentBrowser.php`
- Test: `tests/Feature/ModuleDocumentBrowserTest.php`

**Interfaces:**
- Consumes: model `ModuleFolder`, `ModuleDocument`, `Employee`, `User`, relasi `file`, `creator`, `employee`, `folder`.
- Produces:
  - `public function browse(string $moduleKey, array $filters = [], string $sort = 'newest', int $perPage = 20): array`
  - `$filters` key: `search` (string), `folder_id` (?int), `year` (?int), `employee_id` (?int), `type` (?string), `uploader_id` (?int).
  - Return array:
    - `documents`: `LengthAwarePaginator` berisi `ModuleDocument` dengan eager load `file`, `creator`, `employee`, `folder`.
    - `total` (int), `module_total` (int).
    - `folder_paths`: `array<int,string>` id folder => path `"Induk › Anak"`.
    - `folders`: daftar datar terurut depth-first alfabetis, item `array{id:int,name:string,depth:int,count:int,path:string}`; hanya folder yang punya dokumen di modul (total subtree > 0).
    - `empty_folders`: daftar datar `array{id:int,name:string,depth:int,path:string}` untuk folder dengan total subtree dokumen modul = 0.
    - `years`: `array<int,int>` tahun => jumlah (urut menurun).
    - `employees`: `array<int,array{id:int,name:string,count:int}>` urut nama.
    - `types`: `array<string,array{label:string,count:int}>` urut kanonik `pdf, word, excel, powerpoint, image, zip, link, other`.
    - `uploaders`: `array<int,array{id:int,name:string,count:int}>` urut nama.
    - `has_tagged_documents` (bool): modul punya minimal satu dokumen dengan `employee_id` tidak null.
  - Mapping tipe: ekstensi lowercase `pdf` → `pdf`/`PDF`; `doc`,`docx` → `word`/`Word`; `xls`,`xlsx` → `excel`/`Excel`; `ppt`,`pptx` → `powerpoint`/`PowerPoint`; `jpg`,`jpeg`,`png` → `image`/`Gambar`; `zip` → `zip`/`ZIP`; `file_id` null → `link`/`Tautan Eksternal`; lainnya → `other`/`Lainnya`.
  - Aturan facet: jumlah dihitung dari dokumen yang cocok dengan pencarian + semua filter lain KECUALI facet itu sendiri. Hanya opsi count > 0 yang ditampilkan, kecuali opsi yang sedang terpilih selalu disertakan (count boleh 0). Keberadaan folder di `folders`/`empty_folders` ditentukan dari total dokumen modul, sedangkan `count` folder mengikuti pencarian + filter selain folder.
  - `sort`: `newest` (id desc), `oldest` (id asc), `title` (title asc).
  - Pencarian mencocokkan `title`, `description`, `employee.name`, `file.original_name`, dan path folder; wildcard `%`/`_`/`\` di-escape agar literal.

- [ ] **Step 1: Tulis test service yang gagal**

Di `tests/Feature/ModuleDocumentBrowserTest.php`, buat test dengan `RefreshDatabase` dan helper pembuat folder/dokumen (file palsu di `files` table atau `UploadedFile` tidak diperlukan; buat record `File` langsung dengan ekstensi). Test wajib mencakup:
```php
public function test_daftar_lintas_folder_dengan_path_dan_urutan(): void
public function test_filter_folder_induk_mencakup_subfolder_dan_folder_lain_modul_diabaikan(): void
public function test_pencarian_menemukan_judul_deskripsi_berkas_pegawai_folder_dan_wildcard_literal(): void
public function test_facet_tahun_pegawai_tipe_pengunggah_menghitung_dan_memfilter(): void
public function test_pohon_folder_memisahkan_folder_kosong_dan_menghitung_subtree(): void
```
Assertion kunci: `browse('bmn', ['folder_id' => $induk->id])['total'] === 2` untuk dokumen induk+anak; `browse('bmn', ['search' => '%'])['total'] === 0` bila tidak ada judul mengandung `%`; count `types['pdf']['count']`; opsi `years` yang dipilih tetap ada meski filter lain membuat count 0.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleDocumentBrowserTest`
Expected: FAIL — kelas `ModuleDocumentBrowser` belum ada.

- [ ] **Step 3: Implementasikan service**

Buat `app/Domain/Shared/Services/ModuleDocumentBrowser.php` dengan signature Interfaces di atas. Muat daftar folder modul sekali untuk peta path, subtree, dan pohon; bangun query dasar `ModuleDocument` yang dibatasi folder modul; terapkan filter bertahap; pakai `paginate($perPage)` untuk `documents`; hitung facet dengan query/collection ringan tanpa N+1.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test --filter=ModuleDocumentBrowserTest`
Expected: PASS semua test.

- [ ] **Step 5: Commit**

```bash
git add app/Domain/Shared/Services/ModuleDocumentBrowser.php tests/Feature/ModuleDocumentBrowserTest.php
git commit -m "feat: tambah service penjelajah dokumen dengan facet"
```

---

### Task 2: State filter & tampilan Dokumen-first

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/ModuleFolderFacetedTest.php`

**Interfaces:**
- Consumes: `ModuleDocumentBrowser::browse(...)` dari Task 1.
- Produces (state & method publik komponen):
  - `use Livewire\WithPagination;`
  - Properti publik: `?int $yearFilter = null`, `?int $employeeFilter = null`, `string $typeFilter = ''`, `?int $uploaderFilter = null`, `string $sort = 'newest'`, `bool $manageMode = false` (di samping properti lama).
  - `public function updated($property): void` — `resetPage()` untuk `search`, `currentFolderId`, `yearFilter`, `employeeFilter`, `typeFilter`, `uploaderFilter`, `sort`.
  - `public function clearFilters(): void` — reset `search`, `currentFolderId`, `yearFilter`, `employeeFilter`, `typeFilter`, `uploaderFilter` lalu `resetPage()`.
  - `public function enterFolder(?int $folderId): void` tetap ada; validasi modul; set `currentFolderId`; `resetPage()`.
  - `public function openManageMode(): void` — `authorizeManage()` lalu `manageMode = true`.
  - `public function closeManageMode(): void` — `manageMode = false`.
  - `render()` mengirim `browser` dari service dengan filter `search`, `folder_id => currentFolderId`, `year => yearFilter`, `employee_id => employeeFilter`, `type => typeFilter`, `uploader_id => uploaderFilter`, `sort`.

Tampilan mode Dokumen (default, `manageMode === false`) wajib memuat teks/elemen berikut:
- Input pencarian ber-placeholder `Cari dokumen, keterangan, pegawai, atau folder...` dengan `wire:model.live.debounce.300ms="search"`.
- Tombol `Upload Dokumen` (hanya `canManage`) dan `Kelola Folder` (hanya `canManage`).
- Toolbar ringkasan `Menampilkan {{ $browser['total'] }} dari {{ $browser['module_total'] }} dokumen` dan select urutan opsi `Terbaru`/`Terlama`/`Judul A–Z` terikat `sort`.
- Chip filter aktif untuk setiap filter terpilih + tombol `Hapus semua` (`wire:click="clearFilters"`).
- Panel facet ber-label: `Kategori Folder` (tombol `Semua folder` + `({{ $browser['module_total'] }})`, daftar folder berindentasi `depth` dengan jumlah, `<details>` `Folder tanpa dokumen ({{ count($browser['empty_folders']) }})`), `Tahun Periode`, `Pegawai` (hanya bila `has_tagged_documents`), `Tipe Berkas`, `Pengunggah`. Di layar sempit panel facet dapat dilipat dengan tombol `Filter ({{ jumlah filter aktif }})` (Alpine/`<details>`); di desktop tampil sebagai kolom kiri.
- Setiap tombol/pilihan facet memanggil `enterFolder(...)` atau `$set('yearFilter', ...)`, `$set('employeeFilter', ...)`, `$set('typeFilter', ...)`, `$set('uploaderFilter', ...)` dan menampilkan jumlah. Pilihan aktif memakai `aria-pressed`/`aria-current="true"` dan focus ring terlihat.
- Tabel dokumen dengan heading `Dokumen`, `Lokasi Folder`, `Tag`, `Diunggah`, `Aksi`; tiap baris menampilkan judul, deskripsi bila ada, nama berkas asli bila ada, path folder dari `folder_paths` sebagai tombol yang memanggil `enterFolder($doc->module_folder_id)` agar memfilter folder tersebut, badge pegawai + periode (`period_year`/`period_month`) bila ada, tanggal + nama pengunggah, dan aksi. Aksi memakai `<x-portal.file-actions>` untuk dokumen ber-`file`, tombol `Buka Tautan` untuk `external_url`, serta tombol edit (`openEditDocument`) dan hapus (`deleteDocument`, `wire:confirm`) untuk `canManage`.
- Keadaan kosong: bila `module_total === 0` tampilkan `Belum ada dokumen di modul ini.`; bila `total === 0` tampilkan `Tidak ada dokumen yang cocok dengan filter.` + tombol reset.
- Pagination `{{ $browser['documents']->links() }}` (20 per halaman).

- [ ] **Step 1: Tulis test komponen yang gagal**

Di `tests/Feature/ModuleFolderFacetedTest.php` (seed `RbacSeeder` dan buat user role `Admin BMN`/`Pimpinan` atau permission seperti test lama), tulis minimal:
```php
public function test_mode_dokumen_menampilkan_semua_dokumen_lintas_folder_dengan_path_dan_facet(): void
public function test_filter_folder_induk_pencarian_dan_reset_filter(): void
public function test_filter_tahun_pegawai_tipe_pengunggah_digabung(): void
public function test_pagination_mereset_halaman_saat_filter_berubah(): void
public function test_folder_kosong_tetap_dirender_dalam_grup_terlipat(): void
```
Contoh assertion penting: setelah render awal `assertSee('Dokumen Lelang › 2026')`, `assertSee('Kategori Folder')`, `assertSee('Tipe Berkas')`; setelah `call('enterFolder', $induk->id)` dokumen anak tampil dan dokumen folder lain tidak; `call('clearFilters')` menampilkan semua; `call('gotoPage', 2)` menampilkan dokumen halaman 2, lalu `set('yearFilter', 2026)` membuat dokumen halaman 1 muncul lagi; folder kosong `assertSee('Folder tanpa dokumen')` dan namanya.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: FAIL — tampilan masih mode folder lama; facet dan path belum ada.

- [ ] **Step 3: Ubah komponen Livewire**

Tambahkan `WithPagination`, properti filter, `updated()`, `clearFilters()`, `openManageMode()`, `closeManageMode()`, ubah `enterFolder()` agar `resetPage()`, dan `render()` memanggil `ModuleDocumentBrowser::browse()` lalu mengirim `browser`. Pertahankan method CRUD/upload/edit/delete yang sudah ada.

- [ ] **Step 4: Ubah Blade ke mode Dokumen-first**

Ganti bagian toolbar/grid folder/daftar dokumen lama menjadi mode Dokumen-first dengan panel facet dan tabel sesuai ketentuan di atas. Modal folder & modal upload/edit tetap dipakai (boleh berada di bawah). Mode Kelola Folder sementara diarahkan ke markup lama yang sudah ada (task berikutnya menyempurnakannya).

- [ ] **Step 5: Jalankan test untuk memastikan lulus**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderFacetedTest.php
git commit -m "feat: tampilkan dokumen-first dengan panel facet di folder dokumen"
```

---

### Task 3: Mode Kelola Folder, upload default, dan kompatibilitas

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Modify: `tests/Feature/ModuleFolderFacetedTest.php`
- Test: `tests/Feature/ModuleFolderManagerTest.php`, `tests/Feature/MonitoringDocumentTaggingTest.php` (existing — harus tetap lulus)

**Interfaces:**
- Consumes: state `manageMode`, `currentFolderId`, `allModuleFolders`, `monitoringTagMode` dari Task 2.
- Produces:
  - Mode Kelola Folder (`manageMode === true`, hanya `canManage`): toolbar menampilkan tombol `Kembali ke Daftar Dokumen` (`wire:click="closeManageMode"`), breadcrumb folder (`Semua Folder {moduleLabel}` + `$this->breadcrumbs` via `enterFolder`), tombol `Folder Baru`/`Subfolder Baru` (`openCreateFolder`), grid kartu folder anak (`$this->folders`) dengan tombol `Upload`, edit (`openEditFolder`), hapus (`deleteFolder`, `wire:confirm`), dan tombol `Upload Dokumen` (`openUploadDocument`).
  - `openUploadDocument(?int $folderId = null)` menetapkan `targetFolderId = $folderId ?? $this->currentFolderId` (tidak lagi jatuh ke folder pertama modul).
  - Upload/edit dari filter folder tetap memicu `monitoringTagMode` dan validasi tag yang sama.

- [ ] **Step 1: Tambah test mode kelola dan upload default**

Di `ModuleFolderFacetedTest.php` tambahkan:
```php
public function test_mode_kelola_hanya_untuk_pengelola_dan_berbagi_folder_aktif(): void
public function test_upload_default_mengikuti_folder_aktif_dan_kosong_bila_tidak_ada(): void
public function test_upload_dari_filter_folder_termonitor_menampilkan_field_tag(): void
```
Assertion: `Pimpinan` (`bmn.view` saja) `assertDontSee('Kelola Folder')` dan `call('openManageMode')` → `assertForbidden()`; admin `call('openManageMode')` melihat `Kembali ke Daftar Dokumen`; `enterFolder($induk->id)`, `openManageMode`, `closeManageMode` mempertahankan filter; `openUploadDocument()` di root `assertSet('targetFolderId', null)`, setelah `enterFolder($folder->id)` `assertSet('targetFolderId', $folder->id)`; folder termonitor menampilkan `Pegawai *`, `Tahun Periode *`, `Bulan Periode *`.

- [ ] **Step 2: Jalankan test baru untuk memastikan gagal**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: FAIL — mode kelola/upload default belum sesuai.

- [ ] **Step 3: Implementasikan mode Kelola Folder dan default upload**

Tambahkan conditional `@if($manageMode)` di Blade yang merender markup pengelolaan folder lama (breadcrumb, tombol buat folder, kartu folder, aksi) serta tombol kembali; pastikan di mode Dokumen tombol `Kelola Folder` hanya muncul untuk `canManage`. Ubah `openUploadDocument()` sesuai Interfaces.

- [ ] **Step 4: Jalankan test yang relevan**

Run: `php artisan test --filter="ModuleFolderFacetedTest|ModuleFolderManagerTest|MonitoringDocumentTaggingTest"`
Expected: semua PASS; bila assertion test lama gagal karena teks lama, sesuaikan test lama hanya untuk perubahan kontrak UI yang memang disetujui (nama folder tetap harus terlihat lewat facet/grup terlipat), bukan melemahkan cek izin/CRUD.

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderFacetedTest.php tests/Feature/ModuleFolderManagerTest.php
git commit -m "feat: rapikan mode kelola folder dan default tujuan upload"
```

---

### Task 4: Verifikasi penuh, PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambahkan bagian aditif UX Folder Dokumen)
- Modify: `docs/superpowers/specs/2026-12-15-ux-folder-dokumen-faceted-design.md` hanya bila ada keputusan implementasi yang perlu dicatat (opsional)

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test`
Expected: seluruh test PASS (tidak boleh ada test lama yang dihapus/dilemahkan tanpa alasan kontrak UI).

- [ ] **Step 2: Build aset**

Run: `npm run build`
Expected: sukses.

- [ ] **Step 3: Verifikasi browser lokal (Playwright) dengan database SQLite terisolasi**

Jalankan server lokal terisolasi dan cek minimal: halaman `/kinerja?tab=folders` menampilkan dokumen lintas folder; klik facet folder/tahun/tipe memfilter daftar; pencarian bekerja; chip filter dan `Hapus semua` bekerja; tombol `Kelola Folder` (superadmin) menampilkan breadcrumb + kartu folder dan bisa kembali; upload dari mode dokumen tanpa folder terpilih ditolak; piksel tidak overflow pada lebar 1366px dan 768px; tidak ada error console.

- [ ] **Step 4: Perbarui PRD secara aditif**

Tambahkan subbagian di PRD bagian Folder Dokumen/Pengelompokan Folder Dokumen yang menjelaskan: tampilan dokumen-first dengan facet Kategori Folder, Tahun Periode, Pegawai, Tipe Berkas, Pengunggah; mode Kelola Folder terpisah untuk pengelola; struktur folder dan aturan tag monitoring tetap. Jangan hapus konten lama.

- [ ] **Step 5: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-15-ux-folder-dokumen-faceted-design.md docs/superpowers/plans/2026-12-15-ux-folder-dokumen-faceted.md
git commit -m "docs: catat desain dan kebutuhan UX folder dokumen"
```

- [ ] **Step 6: Review branch sebelum merge**

Minta fresh-context review seluruh diff branch `feat/ux-folder-dokumen-faceted`; perbaiki temuan; jangan merge/push ke `main` tanpa persetujuan user. Setelah disetujui: deploy produksi (view, PHP yang berubah, `public/build`) dan verifikasi halaman modul.
