# Desain Fase 1 — Sidebar Collapsible, Breadcrumb Lokasi, dan Action Dropdown Folder Dokumen (Desember 2026)

## Intent

Review user setelah fitur faceted navigation live meminta tiga perbaikan langsung pada modul Folder Dokumen:

1. Sidebar folder harus tetap ringkas saat jumlah folder/tahun/bulan/subfolder bertambah; parent dapat expand/collapse, default hanya level pertama, state disimpan di localStorage, dan ada animasi halus.
2. Kolom "Lokasi Folder" harus menjadi breadcrumb yang bisa diklik, bukan teks panjang; hover menampilkan path penuh dan path panjang dipotong dengan ellipsis.
3. Aksi tabel harus lebih bersih seperti Google Drive/Notion: Preview tetap terlihat, sementara Download, Salin Link, Rename, Edit Metadata, dan Delete masuk dropdown ⋮ dengan keyboard accessibility, klik di luar untuk menutup, dan animasi halus.

Dokumen ini hanya fase 1 dari tiga fase yang disetujui. Multi-select metadata dan sistem tag dibuat pada fase 2/3.

## Goals

- Terapkan pada `ModuleFolderManager` (tab Folder Dokumen di 8 modul portal) tanpa mengubah halaman lain.
- Sidebar hanya me-render node folder yang terlihat: root secara default, anak muncul setelah parent di-expand.
- Folder terpilih otomatis memperlihatkan seluruh induknya; state expand tambahan dipertahankan di localStorage dan dikembalikan ke Livewire saat komponen dimuat.
- Count dokumen subtree tetap tampil, termasuk folder kosong bernilai 0.
- Breadcrumb lokasi setiap dokumen dapat memfilter satu segmen folder dan tetap terbaca pada layar sempit.
- Dropdown aksi memakai ARIA menu dan navigasi keyboard, bukan hanya mouse.
- Rename membuka modal khusus judul dokumen; Edit Metadata tetap modal lengkap.
- Semua otorisasi, tag monitoring, upload/edit/hapus, pagination, dan pencarian facet yang sudah ada tetap berjalan.

## Non-goals

- Tidak mengubah skema database, tidak menambah dependency, dan tidak mengganti library UI.
- Tidak mengubah menu Arsip/Semua Berkas, Pusat Dokumen, Persuratan, atau tab utama modul lain.
- Tidak mengubah filter dari single-select menjadi multi-select (fase 2).
- Tidak membangun tag dokumen global atau halaman manajemen tag (fase 3).
- Tidak memindahkan folder, membuat bulk action, atau mengubah aturan hak akses.

## Approaches

**A. Tree server-rendered hanya node terlihat (dipilih).**
Livewire menyimpan `expandedFolderIds`; browser menampilkan root dan anak dari folder yang dibuka. localStorage mengembalikan state pada muat berikutnya. DOM tetap kecil walaupun folder banyak dan keyboard/ARIA mudah dikelola.

**B. Semua node dirender lalu disembunyikan client-side (ditolak).**
Paling sederhana, tetapi ribuan folder membuat DOM dan morph Livewire berat.

**C. Virtualized tree JavaScript (ditolak untuk fase ini).**
Skalabilitas maksimal, tetapi menambah complexity dan berisiko pada morph Livewire tanpa library baru.

## Data Contract `ModuleDocumentBrowser::browse()`

Pertahankan keys lama: `documents`, `total`, `module_total`, `folder_paths`, `folders`, `empty_folders`, `years`, `employees`, `types`, `uploaders`, `has_tagged_documents`.

Tambahkan:

- `folder_tree`: daftar datar depth-first node yang sedang terlihat. Item:
  `array{id:int,name:string,depth:int,count:int,total:int,path:string,has_children:bool,expanded:bool}`.
  - `count` = dokumen subtree yang cocok filter lain; boleh 0.
  - `total` = dokumen subtree di seluruh modul; menentukan apakah folder punya anak bermakna.
  - root (`depth=0`) selalu ada bila modul memiliki folder.
  - anak hanya muncul bila parent ID ada pada `expanded_folder_ids` atau merupakan induk dari folder terpilih.
- `folder_path_segments`: `array<int,array<int,array{id:int,name:string}>>` untuk breadcrumb per folder; urutan induk teratas hingga folder itu.
- `expanded_folder_ids`: daftar ID yang benar-benar diekspansi server setelah menggabungkan request client dengan seluruh ancestor folder terpilih.

Input `$filters` menerima key `expanded_folder_ids` (array int); nilai tidak valid dibuang dan di-uniquify.

## Komponen Livewire

Tambahkan:

```php
public array $expandedFolderIds = [];

public function syncExpandedFolders(array $folderIds): void
public function toggleFolder(int $folderId): void

public function showRenameModal = false;
public ?int $renameDocumentId = null;
public string $renameTitle = '';

public function openRenameDocument(int $documentId): void
public function closeRenameModal(): void
public function saveRename(): void
```

- `syncExpandedFolders()` hanya menerima integer, menghapus duplikat, dan menyimpannya apa adanya (tidak otomatis mengexpand leaf terpilih; browser menambah ancestor saat query).
- `toggleFolder()` menambah/menghapus ID, tidak mengubah filter dokumen, tidak reset pagination.
- `openRenameDocument()` memakai `authorizeManage()` dan `findOrFail` scoped module, mengisi `renameTitle`.
- `saveRename()` validasi `renameTitle` wajib, string, maksimum 255; hanya mengubah `title`. Setelah simpan panggil `resetPage()` dan toast.
- Rename tidak mengganti nama file fisik; nama berkas tetap seperti metadata `files.original_name`.

## Tampilan Sidebar

Struktur:

```text
[Semua folder                     48]
▸ 📁 SK Mutasi                    12
▾ 📁 Surat Keputusan              31
    ▸ 📁 2026                      9
    ▸ 📁 2025                     22
      📁 LHE                       0
```

- Baris folder memakai `<div>` biasa; tombol chevron adalah `<button>` dengan `aria-expanded` dan `aria-controls`.
- Nama folder tetap tombol `wire:click="enterFolder(...)"`, bukan summary, agar memfilter tanpa mengubah tree.
- Anak yang terlihat diberi wrapper `.folder-tree-children` dengan animasi CSS `opacity/transform translateY` singkat.
- localStorage key: `bagasta:folder-tree:{moduleKey}:expanded`.
- `x-init` membaca JSON localStorage; jika valid dan berbeda dari server, memanggil `syncExpandedFolders`. Nilai tidak valid diabaikan.
- Toggle memanggil `toggleFolder` dan menyimpan array ke localStorage.
- Folder kosong tetap muncul bila berada pada jalur yang sedang terlihat, dengan badge `0`.

## Breadcrumb Lokasi

Kolom lokasi merender:

```text
📁 SK Mutasi › 2026 › SPMT
```

- Setiap segmen `<button wire:click="enterFolder(ID)">` dengan `title` nama folder.
- `<nav>` kontainer ber-`title` full path; `max-w-[220px]`, `overflow-hidden`, `whitespace-nowrap`, dan segmen `truncate` untuk ellipsis.
- Di layar kecil `max-w-[132px]`; teks tetap tidak memaksa tabel overflow.
- Segmen terakhir tetap dapat diklik untuk memfilter folder daun.

## Dropdown Aksi

Buat Blade component baru `resources/views/components/portal/document-actions.blade.php` dengan props:

```php
documentId, title, file, downloadUrl, externalUrl, canManage
```

Perilaku:

- Tombol Preview/Pratinjau tetap terlihat bila file ada dan dapat dirender; untuk file yang tidak previewable, tampilkan ikon download sebagai primary yang dapat diklik (label tooltip jelas) agar pengguna tidak kehilangan akses.
- Satu tombol ⋮ (`aria-haspopup="menu"`) membuka dropdown.
- Menu berisi, sesuai konteks:
  - Unduh (file)
  - Salin tautan internal
  - Buka tautan eksternal (bila `external_url` terisi)
  - Rename (canManage)
  - Edit Metadata (canManage)
  - Hapus (canManage, `wire:confirm`)
- Item menu memakai `role="menuitem"` dan `tabindex="-1"`.
- Keyboard: Enter/Space membuka menu; ArrowDown/ArrowUp/Home/End memindahkan fokus; Escape menutup dan mengembalikan fokus ke tombol ⋮; klik luar menutup.
- `x-transition` ringan untuk opacity/scale. Tidak perlu plugin Alpine baru.
- Komponen `x-portal.file-actions` lama dapat tetap dipakai modul lain; folder dokumen tidak lagi menampilkannya langsung supaya tombol tidak ganda.

## Batas Data & Keamanan

- Semua lookup folder/dokumen tetap scoped `module_key`; tidak ada endpoint publik baru.
- Method mutasi tetap memanggil `authorizeManage()` dan validasi ID modul.
- Nilai folder yang dikirim JS disanitasi menjadi integer; `syncExpandedFolders()` tidak membuat folder/action baru.
- Nama folder/dokumen/title keluar melalui `{{ }}`; tidak ada raw output.
- Hak edit metadata hanya `canManage`; download tetap memakai route `module-documents.download` dengan otorisasi `FileSource`.
- Tidak ada data atau path file yang dikirim ke localStorage.

## Verifikasi

- Unit/feature:
  - tree awal root saja, expand menampilkan anak, selected leaf menampilkan ancestor.
  - count subtree dan folder kosong terlihat di jalur expand.
  - path segments menghasilkan ID/nama urut dan string full path tetap tersedia.
  - sync/toggle/validasi ID expanded.
  - rename modal hanya mengelola `module_key` yang benar, validasi, update title, tanpa mengganti file.
  - action menu punya Preview visible dan menu Unduh/Salin/Rename/Edit/Delete sesuai `canManage`.
  - breadcrumb setiap segmen dapat `enterFolder`.
  - test lama mode kelola, upload, monitoring tag, permission, dan pagination tetap lulus.
- Browser lokal:
  - klik expand/collapse; muat ulang halaman dan state masih terbuka.
  - keyboard dropdown Tab/Enter/Arrow/Escape dan klik di luar.
  - path panjang menampilkan ellipsis + tooltip.
  - layout desktop 1366 dan mobile 768 tanpa horizontal overflow.
- Full `php artisan test`, Pint check, dan `npm run build`.
