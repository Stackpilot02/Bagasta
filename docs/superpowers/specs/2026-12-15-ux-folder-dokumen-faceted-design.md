# Desain — UX Folder Dokumen Berbasis Faceted Navigation (Desember 2026)

## Latar Belakang & Intent

Hasil rapat review BAGASTA (14 Desember 2026) poin 2: pengguna merasa penelusuran
folder dan subfolder yang banyak melelahkan — setiap kali mencari berkas harus
masuk-keluar folder satu per satu. Data produksi menunjukkan skala masalahnya:

- Kepegawaian: 47 folder (39 subfolder), 56 dokumen
- Kinerja Pegawai: 30 folder (21 subfolder), 48 dokumen
- Keuangan: 29 folder (16 subfolder), 30 dokumen
- Modul lain lebih kecil; total 31 dokumen sudah memiliki tag pegawai + periode monitoring.

Poin ini sempat ditunda saat membangun monitoring (`2026-12-14-monitoring-kepatuhan-design.md`,
bagian 11: "Faceted search folder dokumen — dikerjakan terpisah"). Sekarang
dikerjakan sebagai perbaikan UX mandiri.

Tujuan: membuat tab **Folder Dokumen** terasa cepat dan modern tanpa menghilangkan
struktur folder yang sudah ada. Pengguna tidak lagi wajib menelusuri folder untuk
menemukan berkas; berkas dapat dicari dan disaring lintas folder berdasarkan
atribut yang dimilikinya.

## Goals

- Tab Folder Dokumen langsung menampilkan **semua dokumen modul** (document-first),
  dengan pencarian dan panel facet.
- Facet tersedia: **Kategori/Folder** (pohon dengan jumlah), **Tahun Periode**,
  **Pegawai**, **Tipe Berkas**, dan **Pengunggah**.
- Struktur folder tetap utuh dan tetap bisa dikelola lewat mode **Kelola Folder**
  terpisah (khusus pengguna dengan izin kelola modul).
- Berlaku di semua modul yang memakai komponen bersama `ModuleFolderManager`
  (Kepegawaian, Keuangan, Kinerja Pegawai, BMN, Perlengkapan & Rumah Tangga,
  Perencanaan & Hukum, Persuratan, Pengumuman). Menu Arsip tidak berubah.
- Semua perilaku lama tetap: unggah dokumen/tautan, tag monitoring pegawai + periode,
  edit metadata tanpa mengganti berkas, hapus dokumen/folder beserta berkas fisik,
  pratinjau/salin tautan/unduh melalui komponen aksi berkas yang sudah ada.

## Non-goals

- Tidak ada migrasi skema atau backfill data; facet memakai kolom yang sudah ada
  (`module_folders`, `module_documents`, `files`, `employees`).
- Tidak mengubah aturan wajib tag monitoring pada folder yang termonitor.
- Tidak mengubah tab/menu lain (Arsip, Pusat Dokumen, Persuratan, dsb.) atau
  tampilan halaman utama modul.
- Facet multi-pilih, pencarian tersimpan, atau pencarian teks penuh berbobot tidak
  termasuk iterasi pertama (pilihan facet tunggal per kelompok).
- Tidak menambah library/dependency baru; tetap Livewire + Alpine + Tailwind yang
  sudah ada.

## Pendekatan

**A. Dokumen-dulu dengan panel facet (dipilih).** Tab Folder Dokumen default
menampilkan seluruh dokumen modul dalam satu daftar; navigasi folder menjadi salah
satu facet. Menyelesaikan akar masalah karena pengguna tidak harus mulai dari
folder. Trade-off: perubahan markup/komponen paling besar dibanding B/C, dan daftar
perlu pagination.

**B. Explorer dua panel (ditolak).** Pohon folder di kiri, dokumen folder terpilih
di kanan. Lebih sederhana dan dekat dengan mental model folder, tetapi penelusuran
folder tetap wajib dan filter lintas folder terbatas.

**C. Tambahan view "Semua Dokumen" di samping tampilan lama (ditolak).** Risiko
perubahan paling kecil, tetapi menciptakan dua mode yang harus dipahami pengguna
dan tidak menghilangkan kebiasaan masuk-keluar folder.

## Rancangan Tampilan (Mode Dokumen — default)

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ [Cari dokumen, keterangan, pegawai, atau folder...]   [Upload Dokumen] [Kelola Folder] │
│ Filter aktif: [Folder: SKP ×] [Tahun: 2026 ×] [Hapus semua]                  │
│ Menampilkan 12 dari 48 dokumen                              Urutkan: [Terbaru ▾] │
├───────────────────────┬──────────────────────────────────────────────────────┤
│ KATEGORI FOLDER       │ Dokumen              │ Lokasi Folder │ Tag │ Diunggah │ Aksi │
│ ▸ Semua folder   (48) │ [PDF] SKP Nov 2026   │ Kinerja › SKP │ Jhoni · Nov 26 │ ... │ [preview][copy][download][edit] │
│ ▾ SKP …          (31) │ [XLS] Rekap Tunjangan│ Keuangan › …  │ —              │ ... │ ... │
│   ▸ PPK 2026     (12) │ ...                                                   │
│ ▾ Keuangan       (17) │                                                      │
│ TAHUN PERIODE         │                                                      │
│ ○ Semua  ○ 2026 (31)  │                                                      │
│ PEGAWAI (bila ada)    │                                                      │
│ [Semua pegawai   ▾]   │                                                      │
│ TIPE BERKAS           │                                                      │
│ PDF (20) · XLSX (8) … │                                                      │
│ PENGUNGGAH            │                                                      │
│ [Semua pengunggah ▾]  │                                                      │
└───────────────────────┴──────────────────────────────────────────────────────┘
```

Ketentuan:

1. **Header/toolbar**: kotak pencarian (debounce 300 ms), tombol **Upload Dokumen**
   dan **Kelola Folder** (hanya `canManage`). Chip filter aktif dapat dihapus satu
   per satu; tombol **Hapus semua** mereset seluruh filter/pencarian.
2. **Panel facet** (kiri di desktop, dapat dilipat di layar sempit dengan tombol
   "Filter (n)"):
   - **Kategori Folder**: pohon folder dengan jumlah dokumen di subtree
     (termasuk subfolder). Memilih folder menerapkan filter subtree. Klik jejak
     folder pada baris tabel juga memilih facet folder tersebut. "Semua folder"
     menghapus filter folder. Keberadaan folder di pohon ditentukan dari total
     dokumen modul (bukan hasil filter), sedangkan angka pada tiap folder mengikuti
     pencarian/filter lain yang aktif (boleh 0) agar struktur pohon tidak melompat
     saat memfilter. Folder yang sama sekali belum punya dokumen di modul
     dikelompokkan dalam `<details>` terlipat "Folder tanpa dokumen (n)" — namanya
     tetap dirender di DOM agar bisa dibuka kapan saja dan dipakai sebagai tujuan
     upload.
   - **Tahun Periode**: nilai `period_year` yang ada pada dokumen (mis. 2025, 2026).
     Dokumen tanpa tag periode tidak masuk pilihan tahun; saat "Semua" tetap tampil.
   - **Pegawai**: hanya tampil bila modul memiliki dokumen bertag `employee_id`;
     pilihan berupa daftar/dropdown nama pegawai yang memiliki dokumen (dengan
     jumlah). Bila tidak ada dokumen bertag, facet disembunyikan.
   - **Tipe Berkas**: kelompok ekstensi (PDF, Word, Excel, PowerPoint, Gambar, ZIP,
     Tautan Eksternal) dengan jumlah. Dokumen tautan eksternal masuk kelompok
     "Tautan Eksternal".
   - **Pengunggah**: daftar pengguna `created_by` yang mengunggah dokumen pada
     modul ini, dengan jumlah.
3. **Baris dokumen**: ikon/label ekstensi, judul, deskripsi ringkas (bila ada),
   nama berkas asli (bila ada), **lokasi folder lengkap** (mis. `Kinerja Pegawai ›
   SKP Bulanan dan Tahunan, PPK per Tahun › 2026`) yang dapat diklik untuk
   memfilter folder, badge tag monitoring (nama pegawai + label periode) bila ada,
   tanggal unggah + pengunggah, dan aksi. Aksi memakai `x-portal.file-actions`
   yang sudah ada (pratinjau/unduh/salin tautan) dan tombol edit/hapus untuk
   `canManage`; dokumen tautan eksternal menampilkan tombol buka tautan.
4. **Pencarian**: mencocokkan judul, deskripsi, nama berkas asli, nama pegawai
   bertag, dan nama folder/jalur folder. Pencarian bekerja lintas folder.
5. **Urutan & halaman**: default terbaru (`id` desc), opsi Terlama dan Judul A–Z.
   Daftar dipaginasi 20 baris per halaman; perubahan filter/pencarian/urutan
   mereset halaman ke 1.
6. **Jumlah facet** dihitung dari dokumen yang cocok dengan pencarian dan filter
   lain di luar facet itu sendiri, sehingga angka tetap informatif saat filter
   lain aktif.
7. **Keadaan kosong**:
   - Modul belum punya dokumen: ajakan mengunggah (bila `canManage`) atau pesan
     sederhana.
   - Filter/pencarian tidak menghasilkan apa pun: "Tidak ada dokumen yang cocok"
     + tombol reset filter.
8. **Aksesibilitas**: setiap facet memiliki label, tombol pilihan memakai
   `aria-pressed`/`aria-current`, fokus terlihat (`focus:ring`), dan pencarian
   memiliki label tersembunyi/placeholder yang jelas.

## Mode Kelola Folder

- Tombol **Kelola Folder** (hanya `canManage`) mengganti area konten ke mode
  pengelolaan: breadcrumb folder, tombol **Folder Baru/Subfolder Baru**, grid kartu
  folder anak (jumlah dokumen langsung & subfolder), tombol upload per folder,
  edit, dan hapus — mempertahankan perilaku CRUD folder yang sekarang.
- Mode kelola memakai state `currentFolderId` yang sama dengan filter folder di
  mode dokumen. Saat dibuka, mode kelola mulai di folder yang sedang menjadi
  filter (atau root bila tidak ada filter). Menelusuri folder di mode kelola
  (`enterFolder`) memperbarui `currentFolderId`, sehingga saat kembali ke daftar
  dokumen folder terakhir itulah yang menjadi filter aktif. Folder baru/subfolder
  yang dibuat memakai `currentFolderId` sebagai induk.
- Tombol **Kembali ke Daftar Dokumen** keluar dari mode kelola dengan filter folder
  aktif tetap terbawa.
- Pengguna tanpa `canManage` tidak melihat tombol/mode ini dan tetap ditolak 403
  bila memanggil method pengelolaan secara langsung (otorisasi server tetap).
- Method `enterFolder()` dan `currentFolderId` tetap dipertahankan agar kompatibel
  dengan alur upload/pembuatan subfolder; saat dipakai di mode dokumen, folder
  aktif berarti filter subtree (bukan berarti daftar hanya berisi dokumen langsung
  folder itu).

## Form Upload / Edit Dokumen

- Modal upload/edit yang sudah ada dipertahankan (field folder tujuan, judul,
  deskripsi, berkas/tautan, serta field tag pegawai/tahun/bulan yang muncul otomatis
  untuk folder termonitor).
- Bila pengguna membuka upload dari mode dokumen dengan facet folder aktif, folder
  tujuan default adalah folder tersebut; bila tidak ada facet folder aktif, folder
  tujuan dikosongkan dan wajib dipilih (placeholder "-- Pilih Folder --") agar
  tidak salah unggah. Dari mode kelola di dalam folder, default tetap folder aktif.
- Validasi, penyimpanan berkas, pembersihan berkas lama, dan aturan tag monitoring
  tidak berubah.

## Perilaku Data & Teknis

- Tidak ada migrasi. Facet memakai kolom yang ada:
  - folder: `module_documents.module_folder_id` + hirarki `module_folders.parent_id`;
  - tahun: `module_documents.period_year`;
  - pegawai: `module_documents.employee_id`;
  - tipe: `files.extension` atau `external_url`/`file_id` null;
  - pengunggah: `module_documents.created_by`.
- Semua query dibatasi `module_folders.module_key = moduleKey` seperti sekarang;
  tidak ada kebocoran data antar-modul.
- Muat relasi `folder`, `file`, `creator`, `employee` secara eager; peta jalur
  folder dihitung sekali per render dari daftar folder modul untuk menghindari N+1.
- Filter memakai query SQL (bukan memuat seluruh tabel tanpa batas) dan daftar
  dipaginasi; data facet dihitung efisien dari dokumen yang sudah difilter.
- Pencarian/filter dijalankan di server (Livewire) sehingga state konsisten dan
  aman dari injeksi; tidak ada HTML pengguna yang dirender tanpa escape.

## Perubahan File (perkiraan)

- `app/Livewire/Portal/Shared/ModuleFolderManager.php` — state facet, query dokumen
  lintas folder, mode kelola, reset halaman; method CRUD lama dipertahankan.
- `resources/views/livewire/portal/shared/module-folder-manager.blade.php` —
  tampilan dokumen-first + panel facet + mode kelola; modal lama dipertahankan.
- `tests/Feature/ModuleFolderManagerTest.php` dan test baru (mis.
  `tests/Feature/ModuleFolderFacetedTest.php`) — kontrak perilaku baru.
- Test monitoring yang menyentuh upload/tag (`MonitoringDocumentTaggingTest`)
  tetap harus lulus tanpa perubahan aturan.
- Dokumen PRD diperbarui secara aditif setelah implementasi (catatan UX faceted).

## Verifikasi

- Test fitur:
  - Daftar dokumen lintas folder tampil tanpa masuk folder; path folder tampil.
  - Filter folder induk mencakup dokumen subfolder; reset filter mengembalikan semua.
  - Pencarian judul/deskripsi/pegawai/folder/nama berkas.
  - Filter tahun, pegawai, tipe (termasuk tautan eksternal), dan pengunggah
    bekerja serta dapat digabung (AND).
  - Chip filter aktif dan reset; kosong menampilkan ajakan yang benar.
  - Pagination 20 dan reset halaman saat filter berubah.
  - Mode kelola hanya untuk `canManage`; CRUD folder, upload, edit metadata,
    download/cleanup, dan monopoli izin per modul tetap lulus. Assertion lama yang
    memeriksa nama folder tampil pada render awal tetap terpenuhi karena nama
    folder ada di DOM (termasuk di dalam grup "Folder tanpa dokumen" yang terlipat).
  - Kompatibilitas monitoring: field tag muncul untuk folder termonitor, wajib
    diisi, dan dokumen hasil unggah terhitung.
- `php artisan test` penuh dan `npm run build` sukses.
- Verifikasi browser lokal (Playwright) pada lebar desktop dan 768px: filter,
  pencarian, buka-tutup mode kelola, upload dengan tag, tanpa error console/overflow.
- Deploy produksi: view + `public/build` (dan perubahan PHP terkait), `optimize`,
  lalu cek `/kinerja?tab=folders`, `/kepegawaian?tab=folders`, `/keuangan?tab=folders`.
