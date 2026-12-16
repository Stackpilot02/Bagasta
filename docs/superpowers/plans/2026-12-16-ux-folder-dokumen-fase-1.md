# UX Folder Dokumen Fase 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menerapkan Prompt 1–3 pada Folder Dokumen: sidebar collapsible scalable dengan localStorage, breadcrumb lokasi, dan dropdown aksi dokumen yang keyboard-accessible.

**Architecture:** Service `ModuleDocumentBrowser` menghitung node folder yang sedang terlihat, segmen path, dan ancestor terpilih. Komponen Livewire memegang `expandedFolderIds`, Alpine hanya menyinkronkan state tersebut ke localStorage. Blade menampilkan tree server-rendered dan satu komponen aksi `x-portal.document-actions` dengan Preview tetap terlihat serta menu ⋮.

**Tech Stack:** Laravel 13, Livewire 4, Alpine core, Tailwind CSS 4, PHPUnit 12.5.

**Spec:** `docs/superpowers/specs/2026-12-16-ux-folder-dokumen-fase-1-design.md`

## Global Constraints

- Tanpa migrasi database, dependency baru, permission baru, atau perubahan komponen untuk modul di luar Folder Dokumen.
- Seluruh komentar kode dan pesan commit Bahasa Indonesia.
- Tidak mengubah tab utama modul, mode Kelola Folder, form upload/edit metadata, tag monitoring, pagination, maupun otorisasi per `module_key`.
- Folder yang dipilih harus selalu menampilkan seluruh ancestor, meskipun tidak ada di localStorage.
- localStorage key wajib `bagasta:folder-tree:{moduleKey}:expanded` dan hanya berisi array integer.
- Semua input `expanded_folder_ids` dibersihkan menjadi integer unik.
- Rename hanya mengubah `module_documents.title`, bukan nama file fisik.
- Sebelum push: Pint, `php artisan test`, dan `npm run build` harus lulus.

## Review Focus

- Folder aktif pada level dalam tetap menampilkan jalur ancestor walaupun localStorage kosong/rusak.
- Node folder kosong tetap dapat muncul dan diexpand pada jalur yang sedang terlihat, tanpa membuat sidebar penuh.
- Dropdown action tidak boleh menyembunyikan aksi Download/Preview saat file tidak previewable atau saat pengguna hanya punya izin lihat.
- Rename dari baris dokumen lain tidak boleh memindahkan dokumen ke folder/modul lain.
- Item menu tetap dapat dioperasikan keyboard dan tidak ada dua menu terbuka bersamaan di tabel.

---

### Task 1: Tree folder terlihat dan path segments

**Files:**
- Modify: `app/Domain/Shared/Services/ModuleDocumentBrowser.php`
- Test: `tests/Feature/ModuleDocumentBrowserTest.php`

**Interfaces:**
- Consumes: filters lama plus `expanded_folder_ids` (array<int>).
- Produces:
  - `folder_tree`: `array<int,array{id:int,name:string,depth:int,count:int,total:int,path:string,has_children:bool,expanded:bool}>`
  - `folder_path_segments`: `array<int,array<int,array{id:int,name:string}>>`
  - `expanded_folder_ids`: `array<int,int>`
  - private `buildFolderContext()` menambah `ancestor_ids` (`id => parent IDs dari root ke induk langsung`).
  - private `normalizeExpandedIds(array $ids, array $context): array` membuang ID bukan folder modul dan duplikat.
  - private `buildVisibleFolderTree(array $context, array $totalCounts, array $filteredCounts, ?int $selectedFolderId, array $expandedIds): array`.

- [ ] **Step 1: Tulis test tree/path yang gagal**

Tambahkan `test_tree_folder_hanya_root_dan_anak_yang_dibuka()` dengan folder A(root), B(anak A), C(root), serta dokumen di B:
```php
$kosong = $service->browse('bmn', ['expanded_folder_ids' => []]);
$this->assertSame([$a->id, $c->id], array_column($kosong['folder_tree'], 'id'));
$opened = $service->browse('bmn', ['expanded_folder_ids' => [$a->id]]);
$this->assertSame([$a->id, $b->id, $c->id], array_column($opened['folder_tree'], 'id'));
$selected = $service->browse('bmn', ['folder_id' => $b->id, 'expanded_folder_ids' => []]);
$this->assertSame([$a->id, $b->id, $c->id], array_column($selected['folder_tree'], 'id'));
$this->assertSame([$a->id], $selected['expanded_folder_ids']);
$this->assertSame(0, $selected['folder_tree'][0]['depth']);
$this->assertTrue($selected['folder_tree'][0]['expanded']);
$this->assertSame($b->name, $selected['folder_path_segments'][$b->id][1]['name']);
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleDocumentBrowserTest`
Expected: FAIL karena `folder_tree`/`folder_path_segments`/`expanded_folder_ids` belum ada.

- [ ] **Step 3: Implementasikan tree visible**

Di `buildFolderContext()`, bangun `ancestor_ids` dari `parent_map` dengan guard. Di `browse()`, baca `expanded_folder_ids`, gabung dengan ancestor folder terpilih, kirim ke `buildVisibleFolderTree()`. Tambah `folder_path_segments` saat membangun path. Jangan ubati `folder_paths`/`folders`/`empty_folders` lama.

- [ ] **Step 4: Jalankan test service**

Run: `php artisan test --filter=ModuleDocumentBrowserTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Domain/Shared/Services/ModuleDocumentBrowser.php tests/Feature/ModuleDocumentBrowserTest.php
git commit -m "feat: sediakan tree folder terlihat dan path segments"
```

---

### Task 2: State expand sidebar dan localStorage

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/ModuleFolderFacetedTest.php`

**Interfaces:**
- Consumes: `folder_tree` dan `expanded_folder_ids` dari Task 1.
- Produces:
  - `public array $expandedFolderIds = []`
  - `syncExpandedFolders(array $folderIds): void`
  - `toggleFolder(int $folderId): void`
  - Blade root: `x-data="bagastaFolderTree('{{ $moduleKey }}', @js($browser['expanded_folder_ids']))"`.
  - Chevron: `data-testid="folder-toggle-{{ id }}"`, `aria-expanded="true|false"`.

- [ ] **Step 1: Tulis test komponen yang gagal**

Tambahkan:
```php
public function test_sidebar_default_hanya_folder_level_pertama(): void
public function test_toggle_folder_menampilkan_anak(): void
public function test_sync_expanded_folder_membersihkan_id_invalid(): void
public function test_chevron_mempunyai_state_aria(): void
```
Skenario: folder `Induk`, `Anak`, `Lainnya`. Render awal assertSee `Induk` dan `Lainnya` tetapi `assertDontSee('Anak')`; `call('toggleFolder',$induk->id)` assertSee Anak; `call('syncExpandedFolders',['4', 'x', $induk->id, $induk->id])` assertSet expandedFolderIds `[4,$induk->id]`. Untuk aria, `assertSeeHtml('data-testid="folder-toggle-...')` dan `aria-expanded`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: FAIL karena state/properti/tree belum ada.

- [ ] **Step 3: Implement state Livewire**

Tambahkan properti dan method sesuai Interfaces; `render()` mengirim `'expanded_folder_ids' => $this->expandedFolderIds` ke service.

- [ ] **Step 4: Ubah sidebar menjadi tree**

Ganti flat loop `$browser['folders']` + `<details>` "Folder tanpa dokumen" dengan `folder_tree` depth-first. Gunakan padding `depth * 14px`, chevron button memanggil `toggle(id)`, dan nama button memanggil `enterFolder`. Pertahankan `Semua folder`. Tambahkan CSS/Alpine:
- `bagastaFolderTree()` membaca localStorage, memanggil `syncExpandedFolders` sekali saat init, menyimpan setiap toggle, memanggil `toggleFolder`.
- animasi wrapper `.folder-tree-children` dengan `@keyframes` opacity/translateY.
- JSON invalid diabaikan.
- update test lama `test_folder_kosong_tetap_dirender_dalam_grup_terlipat` menjadi assertion tree: buka induk kosong, assert nama anak kosong muncul.

- [ ] **Step 5: Jalankan test**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderFacetedTest.php
git commit -m "feat: ubah sidebar folder menjadi pohon collapsible"
```

---

### Task 3: Breadcrumb lokasi dokumen

**Files:**
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/ModuleFolderFacetedTest.php`

**Interfaces:**
- Consumes: `folder_path_segments`, `folder_paths`, method `enterFolder(int)`.
- Produces: `<nav class="folder-location-breadcrumb" title="{{ $pathFolder }}">` dengan satu button per segmen `data-folder-crumb="{{ id }}"`.

- [ ] **Step 1: Tulis test HTML yang gagal**

Tambahkan:
```php
public function test_lokasi_folder_menampilkan_breadcrumb_dapat_diklik(): void
```
Buat `Induk > Anak` dan dokumen di Anak; render assertSee `Induk`, `Anak`, `folder-location-breadcrumb`, `data-folder-crumb="..."`, serta assertDontSee satu button path lama dengan class lama `max-w-[240px] text-left text-xs font-medium text-bps-blue-700`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: FAIL.

- [ ] **Step 3: Ganti cell lokasi**

Render `nav` dan separator `›`; setiap segmen `wire:click="enterFolder({{ id }})"`, `title` nama, `truncate`, container `max-w-[220px] sm:max-w-[150px] overflow-hidden whitespace-nowrap`, `title` full path, dan folder icon. Segmen bukan button submit yang memicu form default.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderFacetedTest.php
git commit -m "feat: tampilkan lokasi folder dokumen sebagai breadcrumb"
```

---

### Task 4: Dropdown aksi dan modal Rename

**Files:**
- Create: `resources/views/components/portal/document-actions.blade.php`
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/ModuleFolderFacetedTest.php`

**Interfaces:**
- Consumes: props `documentId:int,title:string,file:?App\Domain\Shared\Models\File,downloadUrl:string,externalUrl:?string,canManage:bool`; method `openRenameDocument`, `closeRenameModal`, `saveRename`, `openEditDocument`, `deleteDocument`.
- Produces:
  - `documentActions(component)` Alpine helper dengan `open`, `items()`, `focusIndex`, `move(delta)`, `openAt(index)`.
  - Preview visible, button `data-testid="document-more-actions"`.
  - menu items testid `document-action-download|copy|open-link|rename|edit|delete`.
  - `renameTitle` bound modal; toast `Judul dokumen berhasil diperbarui.`

- [ ] **Step 1: Tulis test modal rename dan action menu**

Tambahkan:
```php
public function test_modal_rename_hanya_mengubah_judul_dokumen(): void
public function test_action_dropdown_mengandung_menu_dan_aria(): void
public function test_pengguna_lihat_tidak_melihat_rename_edit_delete(): void
```
Rename test: create user Admin BMN, doc title `Judul Lama`; call `openRenameDocument`, set `renameTitle='Judul Baru'`, `saveRename`, assertDatabaseHas title `Judul Baru` dan `file_id` tetap. Action test: create doc file+external; assert component contains `aria-haspopup="menu"`, `role="menu"`, `document-action-download`, `document-action-copy`, `document-action-open-link`, `document-action-rename`, `document-action-edit`, `document-action-delete`, `aria-label="Aksi dokumen"`. View-only test: pimpinan `bmn.view`; call `openRenameDocument` forbidden; rendered action menu tidak punya item rename/edit/delete dan tidak menampilkan Edit/Hapus.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: FAIL.

- [ ] **Step 3: Implement state/method rename**

Tambahkan properties dan methods sesuai Interfaces. `openRenameDocument` scoped module findOrFail + fill; `saveRename` authorize, validate `renameTitle` `required|string|max:255`, update title, resetPage, close, toast. Keep existing metadata modal.

- [ ] **Step 4: Buat komponen aksi dan dropdown markup**

`document-actions.blade.php`:
- Preview memakai `FileSource::resolvePreviewMime()` dan event `file-preview` yang sudah ada.
- Bila tidak previewable, primary button Unduh.
- Dropdown container `x-data="documentActions()"`, `@click.outside`, keydown handler. Menu transition opacity/scale.
- `@once` script mendefinisi function global Alpine.

Di table, ganti blok aksi lama dengan:
```blade
<x-portal.document-actions
  :document-id="$doc->id"
  :title="$doc->title"
  :file="$doc->file"
  :download-url="route('module-documents.download', $doc)"
  :external-url="$doc->external_url"
  :can-manage="$this->canManage"
/>
```
Tampilkan Rename/Edit/Delete hanya via dropdown untuk canManage; jangan pakai `x-portal.file-actions` pada tabel ini. Hapus item lama agar tidak ada tombol ganda.

- [ ] **Step 5: Tambah modal Rename Blade**

Gunakan pola modal existing: fixed overlay, `wire:click.self="closeRenameModal"`, input `wire:model="renameTitle"`, Batal/Simpan, error validation, `autofocus`.

- [ ] **Step 6: Jalankan test**

Run: `php artisan test --filter=ModuleFolderFacetedTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add resources/views/components/portal/document-actions.blade.php app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderFacetedTest.php
git commit -m "feat: ringkas aksi dokumen menjadi menu dropdown"
```

---

### Task 5: Regresi, browser, dokumentasi, dan build

**Files:**
- Modify: `PRD.md`
- Modify only if implementation reveals a needed decision: `docs/superpowers/specs/2026-12-16-ux-folder-dokumen-fase-1-design.md`

- [ ] **Step 1: Jalankan test folder relevan**

Run: `php artisan test --filter="ModuleFolderFacetedTest|ModuleFolderManagerTest|MonitoringDocumentTaggingTest"`
Expected: PASS tanpa melemahkan assertion izin/CRUD/upload/tag.

- [ ] **Step 2: Jalankan seluruh suite dan Pint**

Run: `php artisan test` and `vendor/bin/pint --test app/Domain/Shared/Services/ModuleDocumentBrowser.php app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/components/portal/document-actions.blade.php tests/Feature/ModuleDocumentBrowserTest.php tests/Feature/ModuleFolderFacetedTest.php`
Expected: PASS dan no formatting failure.

- [ ] **Step 3: Build**

Run: `npm run build`
Expected: sukses.

- [ ] **Step 4: Verifikasi browser lokal terisolasi**

Di `/kinerja?tab=folders` dan `/kepegawaian?tab=folders` cek:
- default hanya level pertama; expand/collapse; reload state masih ada;
- breadcrumb segmen klik memfilter dan tooltip full path;
- Preview/Unduh tetap terlihat bila file tidak previewable;
- dropdown keyboard Tab/Enter/ArrowDown/Escape dan klik luar menutup;
- Rename success dan file tetap sama;
- layout 1366/768 tanpa horizontal overflow;
- tidak ada error JS/console.

- [ ] **Step 5: PRD aditif**

Tambahkan subbagian terbaru pada bagian UX Folder Dokumen: pohon collapsible localStorage, breadcrumb lokasi, dropdown action keyboard accessible. Jangan hapus isi lama.

- [ ] **Step 6: Commit**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-ux-folder-dokumen-fase-1-design.md docs/superpowers/plans/2026-12-16-ux-folder-dokumen-fase-1.md
git commit -m "docs: catat UX folder dokumen fase satu"
```

- [ ] **Step 7: Review dan integrasi**

Jalankan fresh-context review seluruh diff. Perbaiki temuan, jalankan suite sekali lagi, lalu tanyakan pilihan merge/PR/deploy ke user.

## Catatan Implementasi (Aditif — hasil review)

- Helper Alpine `bagastaFolderTree` dan `documentActions` didaftarkan lewat `alpine:init` di `resources/js/app.js`, bukan script inline di komponen. Ini mencegah helper tidak terdefinisi saat baris dokumen pertama disisipkan Livewire tanpa reload.
- `syncExpandedFolders()` dan `toggleFolder()` memfilter ID berdasarkan `module_key` modul aktif; ID folder modul lain/tidak valid diabaikan.
- `buildVisibleFolderTree()` tidak lagi menerima `?int $selectedFolderId`; ancestor folder aktif digabung ke `expanded_folder_ids` sebelum pemanggilan (perilaku sama dengan rencana).
- Folder induk dari folder aktif selalu terbuka dan chevron-nya diganti indikator statis agar state server dan localStorage tidak desinkron.
- Animasi diterapkan per baris (`.folder-tree-row`) dan chevron, bukan wrapper `.folder-tree-children`; perilaku visual setara dan `aria-expanded` tetap tersedia.
- Breadcrumb lokasi menyembunyikan segmen tengah dengan penanda `…` dan selalu menampilkan dua segmen terakhir (folder daun) agar tetap dapat diklik pada layar sempit; lebar wadah `max-w-[210px]` dan `sm:max-w-[190px]`.
- Menu aksi memakai `position: fixed` yang dihitung dari posisi tombol agar tidak terpotong container `overflow-x-auto`; item menu `tabindex="-1"` dengan dukungan Home/End, Escape mengembalikan fokus ke tombol ⋮.
- Item Unduh hanya dirender untuk dokumen berberkas; dokumen tautan saja hanya menampilkan Salin Link dan Buka Tautan.
- Test regresi tambahan mencakup scoping modul lain (sync/toggle/rename), validasi judul rename, izin simpan rename, aksi utama per jenis berkas, perubahan `aria-expanded`, serta normalisasi ID dan folder orphan di service.
- Perbaikan pasca-deploy: mode **Kelola Folder** hanya merender subfolder, sehingga dokumen langsung di folder aktif tampak hilang. Ditambahkan properti terhitung `folderDocuments` (query dibatasi `module_key` + folder aktif, 10 per halaman) dan bagian **Dokumen di Folder Ini** pada mode kelola, dengan pesan kosong terpisah untuk folder yang benar-benar kosong. Test regresi: `test_mode_kelola_menampilkan_dokumen_langsung_di_folder_aktif` dan `test_mode_kelola_folder_tanpa_subfolder_dan_dokumen_menampilkan_pesan_kosong`.
- Catatan Blade: beberapa `@php(...)` inline berurutan harus diubah menjadi satu blok `@php ... @endphp` karena `storePhpBlocks` memasangkan `@php` pertama dengan `@endphp` berikutnya dan menelan isi tabel.
