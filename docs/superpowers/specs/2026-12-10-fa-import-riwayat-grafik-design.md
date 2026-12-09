# Desain: Impor FA Asli, Riwayat Periode, dan Grafik Realisasi

**Tanggal:** 2026-12-10
**Status:** Disetujui pengguna pada 2026-12-10
**Modul:** Keuangan — Transparansi Anggaran

## 1. Maksud dan alasan

Operator keuangan setiap periode menerima berkas ekspor FA dari aplikasi BPS pusat berupa `Laporan Fa(asli).xlsx` (±1.006 baris, level akun/output). Saat ini menu Keuangan tidak punya data program/kegiatan dan tidak punya grafik; data harus diisi manual.

Kebutuhan yang disepakati:

- Operator cukup **mengunggah berkas asli**, tanpa mengedit Excel manual.
- Sistem mengambil **hanya baris ringkasan** dengan format seperti `Laporan Fa Detail (edit).xlsx`.
- Hasil ekstraksi **bisa diperiksa dan diedit operator** sebelum dipakai.
- Setiap unggahan disimpan sebagai **riwayat per periode**, bukan menimpa data lama.
- Tampilan Keuangan menambahkan **grafik realisasi**.
- Ada **alert realisasi rendah** di bawah ambang yang disetujui (50%).
- Ada catatan tetap: **"untuk melihat detailnya silahkan buka FA detail terbaru"**.

Alasan: transparansi anggaran harus mengikuti data terbaru tanpa bergantung pada developer, tetapi tetap bisa dikoreksi manusia.

## 2. Tujuan, non-tujuan, anti-tujuan

**Tujuan**

- Impor `.xlsx` asli menjadi alur mandiri di menu Keuangan untuk pemegang `keuangan.manage`.
- Ekstraksi otomatis menghasilkan 20 baris ringkasan sesuai format FA Detail (edit).
- Operator bisa mengubah, menambah, atau menyembunyikan baris hasil ekstraksi pada status draf.
- Publikasi menghasilkan satu snapshot aktif per tahun; snapshot lama tetap dapat dilihat.
- Grafik Pagu vs Realisasi per kegiatan tampil dari snapshot aktif.
- Kegiatan dengan realisasi < 50% mendapat alert merah; 50–75% mendapat penanda oranye ringan.

**Non-tujuan**

- Tidak menggantikan sistem keuangan resmi BPS pusat.
- Tidak mengimpor seluruh 1.006 baris (level akun/output) ke database.
- Tidak membuat grafik tren bulanan: berkas hanya memuat realisasi kumulatif per periode.
- Tidak mengubah struktur folder utama aplikasi dan tidak menambah library chart baru.
- Tidak menyentuh data kepegawaian/arsip selain menyimpan berkas asli lewat `StoreFile` yang sudah ada.

**Anti-tujuan**

- Angka tampilan tidak boleh menjadi hasil penjumlahan baris yang bertumpang tindih (baris induk dan turunan keduanya ada di berkas). Total harus berasal dari baris `JUMLAH SELURUHNYA` pada berkas, dan bisa dikoreksi operator.
- Import tidak boleh menimpa atau menghapus riwayat periode sebelumnya.
- Alert tidak boleh mengubah angka, hanya menandainya.

## 3. Konstren dan fakta yang sudah diverifikasi

- Berkas asli: sheet `GLP039_LAPORAN REALISASI SUPER `, 1.006 baris, 35 kolom.
  - Baris 1: `LAPORAN KETERSEDIAAN DANA DETAIL TA 2026`; baris 3: `Periode Desember 2026`.
  - Baris 7–8: header `Pagu Revisi`, `Lock Pagu`, `Realisasi TA 2026` (`Periode Lalu`, `Periode Ini`, `s.d. Periode`, `%`), `SISA ANGGARAN`.
  - Baris 9: `JUMLAH SELURUHNYA`. **Kolom total di baris ini bergeser satu posisi** terhadap baris data: Pagu Q9 = 8.521.801.000, Lock S9 = 1.795.000, realisasi lalu W9 = 7.986.001.513, periode ini X9 = 105.565.614, kumulatif **Y9** = 8.091.567.127, persentase **AC9** ≈ 0,9495, sisa **AD9** = 428.438.873. (File hasil edit bersesuaian memakai Z9/AB9.) Parser harus mencoba pasangan kolom kumulatif `Z, Y` dan sisa `AE, AD` dan memakai yang pertama berisi angka; validasi tidak boleh mensyaratkan Z9/AE9.
  - Kolom data: B=2, C=3 (kode); D=4, I=9, K=11 (uraian); Q=17 (Pagu Revisi), S=19 (Lock Pagu), W=23 (Periode Lalu), X=24 (Periode Ini), Z=26 (s.d. Periode), AC=29 (%), AE=31 (Sisa).
  - Baris kode juga memuat catatan `*Lock Pagu adalah ...` yang harus dilewati.
- Aturan ekstraksi yang **ditetapkan pengguna**: kode diawali `GG` (case-insensitive), **plus pengecualian** `FAN.ZZ1`, `EBD.955`, `WA.2886`. Kode `FAN.ZZ1` dan `EBD.955` ada di kolom C, bukan B.
- File hasil ekstraksi berisi 20 baris: `GG`, 16 baris `GG.*`, `FAN.ZZ1`, `WA.2886`, `EBD.955`. `GG` adalah baris induk program; 19 baris lain adalah kegiatan.
- Penjumlahan 20 baris tersebut **tidak sama** dengan total di baris 9 karena baris induk dan turunannya sama-sama tercantum. KPI memakai total baris 9; grafik memakai baris kegiatan saja.
- `openspout/openspout` v4.32 sudah ada di `composer.lock` sebagai dependency transitif Filament. Dipakai langsung untuk membaca/menulis `.xlsx` di test dan ditambahkan sebagai require eksplisit di `composer.json` (bukan dependency baru, bukan upgrade mayor).
- Menu Keuangan saat ini: `routes/web.php:35` → `App\Livewire\Portal\Finance\FinanceDashboard`, blade `resources/views/livewire/portal/finance/finance-dashboard.blade.php`, dibungkus `x-portal.module-tabs`. Tab existing: rincian, riwayat revisi, riwayat realisasi, plus tab Folder Dokumen.
- Grafik di proyek hanya di `employee-directory.blade.php` memakai Chart.js v4 dari CDN dengan injeksi `json_encode(..., JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)` dan refresh via `Livewire.hook('morphed')`.
- Tabel `budget_*` existing dipakai form revisi/realisasi manual dan `BudgetSummaryService`; akan dibiarkan apa adanya.

## 4. Pendekatan yang dipertimbangkan

1. **Tabel snapshot baru (DIPILIH)** — `budget_fa_imports` + `budget_fa_rows`. Tabel `budget_*` existing tidak diubah. Paling aman untuk audit, editable per baris, dan riwayat periode natural. Biaya: dua migrasi, action parser, UI, test.
2. **Pakai tabel `budget_*` existing (DITOLAK)** — skema `budget_allocations`/`budget_realizations` berbasis akun dan tanggal, tidak merepresentasikan snapshot kumulatif per periode; berisiko tabrakan dengan input manual dan kehilangan angka asli hasil ekstraksi.
3. **Satu kolom JSON (DITOLAK)** — paling sedikit migrasi, tetapi edit per baris, filter, dan audit lebih rapuh.

Keputusan pengguna: **opsi 1**.

## 5. Rencana implementasi

### 5.1 Migrasi (aditif, tidak menghapus tabel lama)

`budget_fa_imports`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned | PK |
| year | smallint | Tahun anggaran dari TA/periode; dipakai filter dashboard |
| period_label | varchar(100) | Contoh `Desember 2026`, dari baris 3 berkas |
| period_date | date | Tanggal 1 bulan/periode; NULL bila periode tidak bisa dipetakan |
| version | unsignedSmallInt | Versi unggahan untuk periode yang sama, mulai 1 |
| status | varchar(20) | `draft`, `published`, `archived` |
| source_file_id | bigint unsigned nullable | FK ke `files` (berkas asli hasil unggah) |
| total_pagu | decimal(18,2) | Dari Q9, bisa diedit |
| total_lock | decimal(18,2) | Dari S9 |
| total_realisasi_lalu | decimal(18,2) | Dari W9 |
| total_realisasi_ini | decimal(18,2) | Dari X9 |
| total_realisasi | decimal(18,2) | Dari Y9/Z9 (kumulatif) |
| total_persentase | decimal(5,2) | Dari AC9 × 100 |
| total_sisa | decimal(18,2) | Dari AD9/AE9 |
| notes | text nullable | Catatan operator |
| published_at | timestamp nullable | Waktu publikasi |
| uploaded_by | bigint unsigned | FK ke `users` |
| timestamps | | |

Indeks: `(year, status)`, `(period_date, version)`.

`budget_fa_rows`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned | PK |
| budget_fa_import_id | bigint unsigned | FK ke `budget_fa_imports`, cascade |
| code | varchar(50) | `GG.2902`, `FAN.ZZ1`, dll. |
| label | text | Uraian |
| level | varchar(20) | `program` untuk `GG`, `kegiatan` untuk sisanya |
| pagu_revisi | decimal(18,2) | |
| lock_pagu | decimal(18,2) | |
| realisasi_periode_lalu | decimal(18,2) | |
| realisasi_periode_ini | decimal(18,2) | |
| realisasi_kumulatif | decimal(18,2) | |
| persentase | decimal(5,2) | Nilai 0–100 |
| sisa | decimal(18,2) | |
| is_included | boolean | Default true; baris dimatikan tidak tampil di grafik/tabel |
| sort_order | unsignedSmallInt | Urutan asli di berkas |
| timestamps | | |

### 5.2 Action parser

`app/Domain/Finance/Actions/ImportFaDetailAction.php`

- Input: `UploadedFile`, `year`, `uploadedBy`.
- Baca dengan OpenSpout; validasi **sebelum** menulis database:
  - baris 1 mengandung `LAPORAN KETERSEDIAAN DANA DETAIL TA <year>`;
  - baris 3 mengandung `Periode <Bulan> <year>` (nama bulan Indonesia dipetakan ke `period_date`);
  - baris 7–8 mengandung label header wajib di atas;
  - baris 9 kolom A = `JUMLAH SELURUHNYA` dan angka total numerik (dengan fallback kolom seperti di §3).
  - Gagal validasi → `InvalidFaFileException` dengan pesan yang jelas; tidak ada file/DB yang tersimpan.
- Ekstraksi baris:
  - `code = trim(B ?: C)`; lewati bila kosong atau diawali `*LOCK`;
  - ambil bila `strtoupper(code)` diawali `GG` atau masuk allowlist `FAN.ZZ1`, `EBD.955`, `WA.2886`;
  - `label` = nilai pertama tidak kosong di D, lalu I, lalu K; lewati bila tidak ada;
  - `level` = `program` hanya untuk kode `GG`, selainnya `kegiatan`;
  - angka dari kolom Q/S/W/X/Z/AC/AE di atas; kosong → 0; `AC` dikali 100, dibulat 2 desimal;
  - `sort_order` = nomor baris.
- Simpan berkas asli lewat `App\Domain\Shared\Actions\StoreFile` dengan `source_module = 'keuangan'`, `source_label = 'Impor FA <periode>'`, visibilitas `internal`.
- Kembalikan `budget_fa_import` bert status `draft` beserta barisnya. Tidak ada publikasi otomatis.
- Duplikat kode dalam satu berkas: baris pertama yang dipakai, baris berikutnya tetap disimpan dengan `is_included = false` dan ditandai di pratinjau agar operator memutuskan.

### 5.3 UI dan alur

Komponen baru `app/Livewire/Portal/Finance/FaImportManager.php` + blade `resources/views/livewire/portal/finance/fa-import-manager.blade.php`, dirender sebagai **tab internal ke-4 (`activeTab = 4`) di dalam slot utama `FinanceDashboard`**, sebelum tab Folder Dokumen yang berasal dari `x-portal.module-tabs`. Komponen shared tidak diubah.

Tampilan tab:

```
[ Pilih berkas .xlsx ]  [ Unggah & Periksa ]

Periode: Desember 2026        Versi: 1        Status: DRAFT     [total dari baris JUMLAH SELURUHNYA, bisa diedit]
Pratinjau hasil ekstraksi (20 baris):
| ✓ | Kode | Uraian | Level | Pagu | Lock | Realisasi s.d. | % | Sisa | Aksi |
|   | GG   | Program ... | program | ... | ... | ... | ... | ... | edit/hapus |
[ + Tambah baris ]  [ Simpan draf ]  [ Terbitkan ]

Riwayat impor:
| Periode | Versi | Status | Diunggah oleh | Waktu | Aksi |
| Desember 2026 | 1 | published | ... | ... | Lihat / Duplikat / Jadikan aktif |
```

Aturan:

- Unggah & edit & terbitkan hanya untuk `keuangan.manage`; melihat untuk `keuangan.view`.
- Edit inline per baris lewat properti Livewire yang terikat ke `budget_fa_rows`; "Simpan draf" mempersisten perubahan tanpa mengubah status.
- "Terbitkan" mewajibkan minimal satu baris `is_included` dan `total_pagu > 0`; saat publikasi, snapshot `published` **lain dalam tahun yang sama** menjadi `archived`, `published_at` diisi. Satu tahun hanya punya satu snapshot aktif.
- Koreksi pada snapshot sudah terbit **tidak menimpa** riwayat: tombol "Duplikat sebagai draf baru" menyalin baris + total ke versi baru.
- "Jadikan aktif" pada snapshot lama mengembalikannya ke `published` dalam tahun yang sama dan mengarsipkan yang aktif; tidak membuat versi baru.
- Menampilkan snapshot lama bersifat read-only.
- **Alert**: pada tabel pratinjau dan daftar kegiatan grafik, baris dengan `persentase < 50` diberi badge merah "Realisasi rendah"; `50 ≤ persentase < 75` diberi badge oranye "Perlu perhatian"; di atas grafik ditampilkan banner ringkas `"N kegiatan memiliki realisasi di bawah 50%"`.
- **Catatan tetap** persis: `"untuk melihat detailnya silahkan buka FA detail terbaru"`, ditampilkan satu baris di bawah grafik dan satu lagi di tab riwayat.

### 5.4 Grafik dan KPI

- Grafik Chart.js v4 CDN (sama seperti Kepegawaian), ditempatkan di tab rincian `FinanceDashboard` di bawah kartu KPI:
  - `type: 'bar'`, dua dataset: **Pagu Revisi** (biru `#0284c7`) dan **Realisasi s.d. Periode** (hijau `#059669`);
  - label sumbu-X = kode kegiatan, tooltip menampilkan uraian lengkap, persentase, dan sisa;
  - data hanya dari snapshot aktif tahun terpilih, baris `is_included = true` dan `level = 'kegiatan'` (19 baris untuk berkas contoh);
  - ringkasan per program ditampilkan sebagai kartu kecil di atas grafik, bukan grafik kedua;
  - injeksi data memakai `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT`, refresh lewat `Livewire.hook('morphed')` mengikuti pola `employee-directory.blade.php`.
- KPI saat snapshot aktif tersedia (tahun terpilih): `Pagu Awal` tetap memakai `BudgetYear.initial_ceiling`; `Pagu Setelah Revisi` = `total_pagu` (label "Revisi ke-N" tidak ditampilkan untuk snapshot); `Realisasi` = `total_realisasi` dengan progress bar dari `total_persentase`; `Sisa Anggaran` = `total_sisa`. `total_lock`, `total_realisasi_lalu`, dan `total_realisasi_ini` ditampilkan sebagai keterangan kecil di bawah kartu. Tanpa snapshot, KPI memakai `BudgetSummaryService` seperti sekarang.
- `resources/views/portal/dashboard.blade.php` memakai total snapshot aktif untuk Pagu & Realisasi bila tersedia, tanpa menambah grafik baru.
- Tab riwayat revisi dan riwayat realisasi existing tetap dipertahankan; saat snapshot aktif ada, keduanya ditandai sebagai catatan input manual dan tidak dipakai sebagai sumber KPI.

### 5.5 Perubahan dokumentasi

Tambah bagian **9.12 Impor FA Asli dan Grafik Realisasi (Aditif — Desember 2026)** ke `PRD.md` secara aditif, mencakup aturan ekstraksi `GG` + pengecualian, alur unggah–periksa–terbit, riwayat per periode, alert 50%, catatan, dan grafik. Tidak menghapus/mengganti bagian lama.

### 5.6 Test

`tests/Feature/FaImportTest.php` (RefreshDatabase, pola `FinanceModuleTest.php`):

- parser menghasilkan tepat 20 baris dari fixture sintetis OpenSpout yang meniru quirk baris 9, kode `FAN.ZZ1`/`EBD.955`/`WA.2886` tidak terlewat, catatan `*Lock Pagu` dilewati;
- persentase `0,9495` tersimpan sebagai `94,95`; total memakai baris 9 (Y9/AD9), bukan jumlah baris;
- berkas dengan header/periode/total salah ditolak tanpa file/DB tersimpan;
- admin `keuangan.manage` bisa unggah, edit baris, simpan draf, terbitkan; publikasi mengarsipkan snapshot aktif lain dalam tahun yang sama;
- user tanpa `keuangan.manage` forbidden untuk unggah/edit/terbit; user `keuangan.view` bisa melihat;
- duplikat snapshot menghasilkan versi baru dan tidak mengubah riwayat; "Jadikan aktif" mengembalikan snapshot lama tanpa versi baru;
- alert: baris 16,5% dan 35,9% berstatus merah, 67,1% oranye, 98% tidak ber-alert; banner menghitung yang < 50%;
- halaman Keuangan dengan snapshot aktif mengandung data grafik, KPI dari snapshot, dan catatan `"untuk melihat detailnya silahkan buka FA detail terbaru"`;
- `php artisan test` seluruhnya lulus; `npm run build` sukses bila ada perubahan aset.

## 6. Keputusan teknis kecil yang diserahkan ke pembangun

- Nama props Livewire dan tata letak CSS mengikuti gaya komponen existing.
- Periode yang nama bulannya tidak dikenal: `period_date = null`, `period_label` tetap dipakai, versi tetap dihitung.
- Baris tambahan hasil edit ditempatkan di akhir daftar.
- Format angka tampilan mengikuti `number_format` yang sudah dipakai di `FinanceDashboard`.
- Warna badge alert mengikuti token BPS yang sudah ada (merah/oranye) tanpa CSS baru yang berat.

## 7. Urutan kerja ringkas

1. Migrasi + model + relasi.
2. Action parser + test parser.
3. Komponen Livewire unggah/pratinjau/edit/terbit/riwayat + test.
4. Integrasi tab di `FinanceDashboard` + grafik + KPI + alert + catatan + test.
5. Update PRD aditif, jalankan test & build, commit granular ke **branch fitur**, buat Pull Request, tunggu review/merge pengguna. **Tidak push langsung ke `main`.**
