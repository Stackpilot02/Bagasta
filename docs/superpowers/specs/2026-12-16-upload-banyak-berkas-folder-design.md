# Desain: Upload Banyak Berkas ke Satu Folder (2026-12-16)

## Intent dan mengapa

Saat ini form **Upload Dokumen** di Folder Dokumen hanya menerima satu berkas (`fileUpload`) dan membuat satu dokumen. Pengguna ingin dapat memilih beberapa berkas sekaligus untuk diunggah ke folder tujuan yang sama. Berdasarkan pilihan pengguna: setiap berkas menjadi satu dokumen dengan **judul otomatis dari nama berkas**, dan **metadata (pegawai, tahun/bulan, keterangan, Jumlah JP) berlaku sama untuk semua berkas**.

## Tujuan

- Pada mode **tambah dokumen** (`editingDocumentId === null`), input berkas menerima banyak berkas sekaligus (`multiple`), maksimal **20 berkas per unggahan**, tiap berkas maksimal 25 MB dengan tipe yang sama seperti sekarang (pdf, doc, docx, xls, xlsx, ppt, pptx, jpg, jpeg, png, zip).
- Setiap berkas membuat satu `ModuleDocument` di folder tujuan dengan judul otomatis dari nama berkas tanpa ekstensi (dipotong maksimal 255 karakter); nama berkas fisik tetap tersimpan.
- Metadata bersama (folder tujuan, keterangan, pegawai/tahun/bulan untuk folder termonitor, `documentJpValues`) diterapkan ke semua dokumen yang dibuat. Setiap dokumen folder JP mendapat entri `MonitoringEntry` tertaut sendiri dengan nilai JP yang sama (sinkronisasi yang sudah ada dipanggil per dokumen).
- Perilaku lama tetap: tambah tautan eksternal tanpa berkas tetap membuat satu dokumen tautan; unggah satu berkas dengan Judul Dokumen manual tetap memakai judul manual; mode **edit dokumen** tetap mengganti satu berkas seperti sekarang.
- Jika lebih dari satu berkas dipilih, Judul Dokumen manual diabaikan (judul tiap dokumen dari nama berkas). Tautan eksternal tidak boleh diisi bersamaan dengan multi-berkas (validasi error).

## Non-goal / anti-goal

- Tidak menambah skema database, route, dependency, atau komponen baru.
- Tidak mengubah modal edit dokumen, pengelolaan folder, tag monitoring, atau logika verifikasi.
- Tidak membuat antrean upload/background job; upload tetap diproses pada request Livewire.

## Kendala

- Livewire mendukung properti array untuk multiple upload (`wire:model="fileUploads"` dengan `multiple`); validasi per berkas memakai `fileUploads.*`.
- Menjaga kompatibilitas test/aksi lama: properti `fileUpload` (single) tetap dipakai untuk mode edit; pada mode tambah, bila `fileUploads` kosong tetapi `fileUpload` terisi (pemanggilan lama/test), diperlakukan sebagai satu berkas.
- Penyimpanan beberapa berkas harus atomik terhadap database: semua dokumen + entri JP dibuat dalam satu transaksi; jika gagal, berkas yang sudah tersimpan dihapus agar tidak menjadi orphan.

## Pendekatan yang dipertimbangkan

1. **Properti array `fileUploads` untuk mode tambah + fallback `fileUpload` (dipilih):** UI baru `multiple`, mode edit dan test lama tetap jalan, implementasi terpusat di `saveDocument()`.
2. **Mengganti `fileUpload` menjadi array untuk semua mode termasuk edit:** memaksa edit memakai array dan mengubah banyak test tanpa manfaat.
3. **Endpoint upload terpisah per berkas dari JavaScript:** menambah kompleksitas dan komponen baru yang tidak diperlukan.

## Desain implementasi

- `ModuleFolderManager`:
  - Tambah `public array $fileUploads = [];`; `resetDocumentForm()` mengosongkan `fileUploads` juga.
  - Validasi:
    - selalu: `fileUpload` (single, nullable, aturan lama) dan `fileUploads` (`nullable|array|max:20`), `fileUploads.*` (`file|mimes:...|max:25600`).
    - tentukan `$files`: jika mode tambah dan `fileUploads` tidak kosong → `fileUploads`; jika mode tambah dan kosong tetapi `fileUpload` ada → `[$fileUpload]`; jika mode edit → `fileUpload` single.
    - bila count($files) === 0 dan tautan eksternal kosong → error `fileUploads` "Unggah minimal satu berkas atau isi tautan eksternal."
    - bila count($files) > 1 dan `externalUrl` terisi → error `externalUrl` "Tautan eksternal hanya dapat dipakai untuk satu dokumen."
  - Penyimpanan:
    - Mode edit: perilaku sekarang (satu berkas, judul manual).
    - Mode tambah tanpa berkas (tautan): satu dokumen dengan judul manual (wajib seperti sekarang).
    - Mode tambah dengan berkas: loop tiap berkas; simpan via `StoreFile`; judul = manual bila hanya 1 berkas dan `documentTitle` terisi, selain itu `pathinfo(originalName, PATHINFO_FILENAME)` (fallback 'Dokumen', maks 255); buat `ModuleDocument` dengan metadata/tag bersama (`external_url` hanya untuk mode satu berkas/tautan); panggil `syncDocumentJpEntries($doc)` per dokumen.
    - Semua pembuatan dokumen + entri dalam `DB::transaction`; bila exception, hapus berkas yang sudah di-StoreFile lalu rethrow.
  - `openEditDocument` tetap memakai `fileUpload`; mode tambah memakai `fileUploads`.
- View `module-folder-manager.blade.php`:
  - Saat `$editingDocumentId` null: input `type="file" multiple wire:model="fileUploads"` dengan teks bantuan "Bisa pilih beberapa berkas sekaligus; judul otomatis dari nama berkas." dan error `fileUploads` / `fileUploads.*`.
  - Saat edit: tetap input single `fileUpload` seperti sekarang.
  - Label Judul Dokumen diberi keterangan bahwa untuk multi-upload judul otomatis dari nama berkas.
- Test baru (`ModuleFolderMultiUploadTest` atau tambahan di test yang ada):
  - Upload 3 berkas ke folder yang sama → 3 `ModuleDocument` dengan judul dari nama berkas (tanpa ekstensi), metadata/tag sama, 3 file tersimpan di disk.
  - Upload 2 berkas di folder JP dengan `documentJpValues` → 2 dokumen + 2 `MonitoringEntry` bernilai sama.
  - Multi-upload mengabaikan `documentTitle` manual.
  - Satu berkas dengan judul manual → tetap memakai judul manual.
  - Lebih dari 20 berkas ditolak; tidak ada dokumen dibuat.
  - Multi-berkas dengan tautan eksternal ditolak.
  - Tanpa berkas tanpa tautan → error validasi.
  - Regresi: test lama `ModuleFolderFacetedTest`, `MonitoringDocumentTaggingTest`, `MonitoringDocumentJpTest`, `ModuleFolderManagerTest` tetap lulus.
- PRD ditambah catatan aditif (9.25).

## Yang tersisa untuk implementasi

- Terapkan perubahan komponen/view, test TDD, jalankan suite penuh + Pint + build, review independen, lalu integrasi/deploy.
