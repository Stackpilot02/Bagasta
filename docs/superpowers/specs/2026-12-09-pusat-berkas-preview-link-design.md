# Desain: Pusat Berkas — Pratinjau, Tautan, dan Arsip Terpadu

Tanggal: 2026-12-09
Status: Menunggu persetujuan
Pemilik: BAGASTA 1.0

## 1. Tujuan

Tiga kemampuan baru untuk semua berkas yang diunggah ke BAGASTA:

1. **Pratinjau** — ikon mata pada setiap berkas membuka pratinjau dokumen di dalam aplikasi.
2. **Tautan** — formulir unggah dapat menyimpan tautan dokumen, dan setiap berkas punya ikon "salin tautan".
3. **Arsip Terpadu** — tab "Semua Berkas" di menu Arsip yang menampilkan seluruh berkas dari semua menu, lengkap dengan asal menu/folder dan filter tanggal diubah serta asal menu.

## 2. Keputusan yang Sudah Disetujui

- Asal berkas dicatat sebagai **kolom baru pada tabel `files`** (pendekatan A), bukan tabel penghubung.
- Daftar semua berkas dapat dilihat **semua pegawai**.
- Berkas asal **Kepegawaian** dikecualikan dari daftar gabungan dan hanya terlihat oleh Super Admin (dan Admin Kepegawaian di dalam menu Kepegawaian).
- Pratinjau terbatas pada jenis yang bisa dirender browser: **PDF dan gambar**. Word/Excel/ZIP hanya menampilkan keterangan + tombol unduh.
- Tautan yang disalin adalah **tautan internal** (wajib login), bukan tautan publik.
- "Semua Berkas" berupa **tab ketiga di menu Arsip**, bukan menu sidebar baru.

## 3. Perubahan Skema

Migrasi baru `add_source_metadata_to_files_table` (aditif, tidak mengubah kolom lama):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `source_module` | string(50), nullable, index | Kunci modul asal: `arsip`, `persuratan`, `pusat-dokumen`, `kepegawaian`, `keuangan`, `perencanaan_hukum`, `kinerja`, `bmn`, `perlengkapan`, `dokumentasi`, `lainnya` |
| `source_label` | string(255), nullable | Keterangan asal yang ramah dibaca, mis. `Arsip › SK CPNS` atau `Kepegawaian › Dokumen Pegawai` |
| `visibility` | string(20), default `internal`, index | `internal` = semua pegawai; `restricted` = hanya Super Admin / Admin Kepegawaian |
| `external_url` | string(500), nullable | Tautan dokumen yang ditempel pengguna (opsional) |

Berkas lama diisi sekali lewat perintah `php artisan files:backfill-source` (idempoten, bisa dijalankan ulang). Pemetaan:

- `archives.file_id` → `arsip`, label `Arsip › <kategori>`
- `employee_documents.file_id` → `kepegawaian`, `restricted`
- `performance_evidences.file_id` → `kinerja`
- `budget_revisions.document_file_id` → `keuangan`
- `legal_documents.file_id` → `perencanaan_hukum`
- `incoming_letters`, `outgoing_letters`, `sk_letters`, `bast_letters`, `spd_letters`, `duty_letters` → `persuratan`
- `document_templates.template_file_id` → `pusat-dokumen`
- `module_documents.file_id` → modul folder (`ModuleFolder::MODULES`) + jalur folder
- Sisanya → `lainnya`

## 4. Komponen Backend

### 4.1 `App\Domain\Shared\Support\FileSource`

Konstanta + label + aturan visibilitas terpusat:

```php
FileSource::LABELS = [
    'arsip' => 'Arsip', 'persuratan' => 'Persuratan', ...
];
FileSource::RESTRICTED = ['kepegawaian'];
FileSource::canView(?User $user, File $file): bool
```

Aturan `canView`: berkas `restricted` hanya untuk Super Admin atau pemilik `pegawai.manage`; selain itu cukup izin `file.download` (perilaku lama).

### 4.2 Pratinjau

- Route: `GET files/{file}/preview` → `FileDownloadController@preview`, nama `files.preview`.
- Mengembalikan respons `inline` (`Content-Disposition: inline`) dengan `X-Content-Type-Options: nosniff`. CSP tidak dipasang karena dapat memblokir penampil PDF bawaan browser.
- Hanya `application/pdf`, `image/jpeg`, `image/png`, `image/gif`, `image/webp`. Jenis lain → `415`.
- Izin & visibilitas diperiksa dengan `FileSource::canView`.

### 4.3 Aksi bersama

Komponen Blade `x-portal.file-actions :file="$file"` berisi tiga tombol:

- **Mata** → memicu event `file-preview` (modal global). Tombol selalu ditampilkan; modal yang menentukan apakah berkas bisa dirender atau hanya menampilkan keterangan + unduh.
- Deteksi pratinjau memakai `FileSource::resolvePreviewMime` (MIME → ekstensi → nama berkas), sehingga berkas lama bermime generik tetap bisa dipratinjau.
- **Unduh** → `route('files.download', $file)`.
- **Salin tautan** → `navigator.clipboard.writeText(route('files.preview', $file))`, umpan balik "Tautan disalin".

Komponen modal global `x-portal.file-preview-modal` dipasang sekali di `components/layouts/portal.blade.php`. Modal menampilkan `<iframe>` untuk PDF, `<img>` untuk gambar, dan panel keterangan + unduh untuk jenis lain. Modal bisa ditutup dengan tombol, klik latar, atau `Esc`.

### 4.4 Titik unggah yang diperbarui (8)

| Lokasi | `source_module` | `source_label` |
|---|---|---|
| `ArchiveIndex` | `arsip` | `Arsip › <kategori>` |
| `CorrespondenceIndex` | `persuratan` | `Persuratan › <jenis surat>` |
| `DocumentCenterIndex` | `pusat-dokumen` | `Pusat Dokumen › Template` |
| `EmployeeDirectory` | `kepegawaian` (restricted) | `Kepegawaian › Dokumen Pegawai` |
| `FinanceDashboard` | `keuangan` | `Keuangan › Revisi Anggaran` |
| `PlanningLegalIndex` | `perencanaan_hukum` | `Perencanaan & Hukum › Dokumen Hukum` |
| `ModuleFolderManager` | kunci modul folder | `<Modul> › <jalur folder>` |
| `SavePerformanceEntryAction` | `kinerja` | `Kinerja › Bukti Dukung` |

Setiap formulir unggah mendapat isian opsional **"Tautan Dokumen"** (`external_url`). Berkas tetap wajib di modul yang saat ini mewajibkannya; tautan adalah pelengkap, bukan pengganti berkas.

## 5. UI Daftar Semua Berkas

Komponen Livewire baru `App\Livewire\Portal\Archive\FileLibrary`:

- Kolom: nama berkas, asal (`source_label`), pengunggah, ukuran, terakhir diubah, aksi.
- Filter:
  - kata kunci nama berkas,
  - asal menu (dropdown dari `FileSource::LABELS`),
  - rentang tanggal diubah (`date_from`, `date_to`),
  - urutan tanggal diubah (terbaru/terlama),
  - jumlah per halaman (15/30/50).
- Paginasi 15 baris, `queryString` agar filter bisa dibagikan.
- Query: `files` dengan `source_module` terisi, mengecualikan `restricted` kecuali `FileSource::canView`.
- Tab ditambahkan dengan memperluas `x-portal.module-tabs` agar mendukung slot `extra` (tab ketiga), sehingga tab utama dan Folder Dokumen tetap utuh.

## 6. Hak Akses

| Aksi | Syarat |
|---|---|
| Melihat tab Semua Berkas | `arsip.view` (dimiliki semua role) |
| Melihat berkas internal | `file.download` |
| Melihat/pratinjau berkas `restricted` | Super Admin atau `pegawai.manage` |
| Unggah + isi tautan | izin unggah modul masing-masing (tidak berubah) |

`FileSource::canView` dipakai di pratinjau dan unduh; daftar Semua Berkas memakai aturan yang sama. Tidak ada izin baru yang ditambahkan ke seeder.

## 7. Rencana Uji

Feature test baru:

1. `FileLibraryTest`
   - pegawai biasa tidak melihat berkas `kepegawaian`;
   - Super Admin melihatnya;
   - filter asal menu dan rentang tanggal bekerja;
   - filter `date_from`/`date_to` memakai `updated_at`.
2. `FilePreviewTest`
   - PDF/gambar → 200, `Content-Disposition: inline`;
   - DOCX → 415;
   - berkas `restricted` → 403 untuk pegawai biasa, 200 untuk Super Admin;
   - tamu → redirect login.
3. `FileSourceBackfillTest`
   - perintah mengisi `source_module`/`source_label` dari relasi arsip & kepegawaian;
   - perintah aman dijalankan dua kali.

Regresi: seluruh test yang ada harus tetap lulus.

## 8. Risiko dan Catatan

- Berkas lama baru punya metadata setelah perintah backfill dijalankan saat deploy.
- Pratinjau PDF memakai penampil bawaan browser; tidak ada konverter di server.
- `navigator.clipboard` butuh HTTPS (produksi sudah HTTPS).
- Berkas yang tidak dikenal relasinya akan tampil sebagai `lainnya`, bukan disembunyikan.
- Di luar cakupan: pratinjau Word/Excel, tautan publik tanpa login, pencarian isi dokumen.

## 9. Urutan Pengerjaan

1. Migrasi + model + `FileSource` + perintah backfill + test.
2. Route/controller pratinjau + modal global + komponen aksi berkas + test.
3. Terapkan komponen aksi & isian tautan ke 8 titik unggah/daftar.
4. Tab Semua Berkas + filter + test.
5. Jalankan seluruh test, build aset, perbarui PRD.md dan DEPLOYMENT.md secara aditif.

## 10. Catatan Implementasi

- Semua task diimplementasikan di branch `feat/pusat-berkas` (lihat `docs/superpowers/plans/2026-12-09-pusat-berkas.md`).
- CSP pada respons pratinjau tidak dipasang agar penampil PDF bawaan browser tidak terblokir; proteksi tetap memakai whitelist MIME dan `X-Content-Type-Options: nosniff`.
- Pusat Dokumen, Folder Modul, dan Bukti Kinerja sudah memiliki mekanisme tautan sendiri, sehingga tidak ditambah input baru; nilai `files.external_url` disinkronkan dari tautan yang sudah ada.
- Tautan pratinjau/salin memakai atribut `data-*` agar URL tidak ter-escape di atribut `onclick`.
