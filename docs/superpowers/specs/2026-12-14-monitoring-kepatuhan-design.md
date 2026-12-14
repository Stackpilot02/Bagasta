# Desain: Monitoring Kepatuhan Pengumpulan Dokumen & JP BAGASTA

Tanggal: 14 Desember 2026
Status: menunggu persetujuan
Konteks: hasil rapat review BAGASTA—aplikasi tidak berhenti sebagai tempat unggah berkas, tetapi dapat menjawab pertanyaan seperti “pegawai atas nama Jhoni belum mengumpulkan SKP November”.

---

## 1. Tujuan

1. Menyediakan monitoring kepatuhan per pegawai untuk kewajiban yang dapat dikonfigurasi.
2. Menampilkan ringkasan di Dashboard tanpa menambah item sidebar baru.
3. Menyediakan halaman detail lewat tombol **Lihat semua** untuk filter, koreksi, dan verifikasi.
4. Mendukung dua jenis kewajiban:
   - **Berbasis dokumen** — “sudah” bila ada dokumen pegawai pada periode terkait (mis. SKP bulanan, Bukti Lapor SPT tahunan, Absensi Pegawai).
   - **Berbasis angka** — “terpenuhi” bila akumulasi nilai mencapai target (mis. 20 JP per tahun).

## 2. Keputusan yang disepakati

| Topik | Keputusan |
|---|---|
| Definisi “sudah mengumpulkan” | Sudah ada dokumen yang terhubung ke pegawai + periode, atau dikoreksi manual oleh pengelola |
| Atribusi dokumen | Form unggah folder bertambah pilihan **Pegawai** dan **Periode**; otomatis menandai status |
| Peserta monitoring | Semua pegawai aktif ber-NIP, kecuali akun sistem (`000000000000000000`) |
| Tenggat | **Tanpa tenggat**; status hanya **Sudah** / **Belum** (angka: **Terpenuhi** / **Belum terpenuhi**) |
| Sumber JP | Usulan pegawai (unggah bukti) + verifikasi pengelola; pengelola juga dapat input langsung |
| Tempat usulan JP | Modal dari kartu monitoring pribadi di Dashboard |
| Hak akses | Izin baru `monitoring.view` dan `monitoring.manage`; pegawai biasa hanya melihat status pribadi |
| Item fase pertama | SKP bulanan, JP tahunan (target 20), Bukti Lapor SPT tahunan, Absensi Pegawai bulanan |
| Ekspor | Belum termasuk fase pertama |
| Penempatan | Kartu di Dashboard + halaman detail `/monitoring` tanpa item sidebar baru |

## 3. Model data

### 3.1 Tabel baru `monitoring_items`

Konfigurasi satu kewajiban monitoring.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| name | string(150) | Nama kartu, mis. “SKP Bulanan” |
| slug | string(150), unik | Kunci stabil untuk seeder dan URL |
| description | string(500), nullable | Penjelasan singkat |
| type | enum `document`,`numeric` | Jenis kewajiban |
| period_type | enum `monthly`,`yearly` | Periode penilaian |
| target_value | decimal(8,2), default 1 | Dokumen: jumlah minimal berkas. Angka: target nilai (mis. 20.00) |
| unit_label | string(30), nullable | Satuan angka, mis. “JP” |
| source_module_key | string(50), nullable | Modul folder sumber (mis. `kinerja`) |
| source_folder_id | FK `module_folders`, nullable | Folder sumber bukti; subfolder ikut dihitung |
| icon | string(50), default `o-clipboard-document-check` | Nama Heroicon |
| accent | string(20), default `bps-blue` | `bps-blue`, `bps-green`, `bps-orange` |
| is_active | boolean, default true | Item nonaktif tidak tampil di Dashboard |
| sort_order | unsigned int, default 0 | Urutan kartu |
| created_by | FK `users`, nullable | |
| timestamps | | |

### 3.2 Tabel baru `monitoring_entries`

Nilai terverifikasi untuk item **numeric** (satu baris = satu kegiatan/sertifikat).

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| monitoring_item_id | FK cascade | |
| employee_id | FK `employees` cascade | |
| period_year | smallint | |
| period_month | tinyint, nullable | Null untuk item tahunan |
| title | string(255) | Nama kegiatan |
| value | decimal(8,2) | Jumlah JP |
| source | enum `manual`,`submission` | |
| monitoring_submission_id | FK nullable, nullOnDelete | Terisi bila berasal dari usulan |
| note | string(500), nullable | Catatan verifikator |
| recorded_by | FK `users`, nullable | |
| timestamps | | |

Indeks: `(monitoring_item_id, period_year, period_month)`, `(employee_id)`.

### 3.3 Tabel baru `monitoring_submissions`

Usulan pegawai untuk item numeric.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| monitoring_item_id | FK cascade | |
| employee_id | FK cascade | |
| period_year | smallint | |
| period_month | tinyint, nullable | |
| title | string(255) | Nama kegiatan |
| activity_date | date, nullable | Tanggal kegiatan |
| value | decimal(8,2) | JP yang diusulkan |
| file_id | FK `files`, nullable | Sertifikat/bukti |
| status | enum `pending`,`approved`,`rejected`, default pending | |
| reviewed_by | FK `users`, nullable | |
| reviewed_at | timestamp, nullable | |
| review_note | string(500), nullable | |
| timestamps | | |

Indeks: `(monitoring_item_id, employee_id, status)`.

### 3.4 Tabel baru `monitoring_overrides`

Koreksi manual status item **document**.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | |
| monitoring_item_id | FK cascade | |
| employee_id | FK cascade | |
| period_year | smallint | |
| period_month | tinyint, nullable | |
| status | enum `done`,`pending` | |
| note | string(500), nullable | Alasan koreksi |
| updated_by | FK `users`, nullable | |
| timestamps | | |

Unik: `(monitoring_item_id, employee_id, period_year, period_month)`.

### 3.5 Perubahan `module_documents`

Tambahan kolom nullable:

- `employee_id` FK `employees`, nullOnDelete
- `period_year` smallint, nullable
- `period_month` tinyint, nullable
- indeks `(employee_id, period_year, period_month)`

Kolom wajib diisi **hanya** saat folder tujuan termasuk folder sumber item monitoring aktif. Dokumen lama tetap valid (null) dan tidak dihitung sampai ditandai.

## 4. Aturan perhitungan status

### 4.1 Item dokumen

Untuk pegawai + periode:

1. Hitung dokumen pada folder sumber (termasuk subfolder) dengan `employee_id`, `period_year`, dan `period_month` yang cocok.
2. **Sudah** bila jumlah dokumen ≥ `target_value`.
3. Bila ada baris `monitoring_overrides` untuk kombinasi tersebut, status override yang dipakai (bisa **Sudah** tanpa dokumen atau **Belum** walau dokumen ada).
4. Menghapus dokumen mengembalikan status otomatis, kecuali ada override.

### 4.2 Item angka

1. `total = SUM(monitoring_entries.value)` untuk pegawai + periode.
2. **Terpenuhi** bila `total >= target_value`.
3. Usulan berstatus `pending` tidak menambah total; ditampilkan terpisah sebagai “menunggu verifikasi”.

### 4.3 Periode

- `monthly`: bulan + tahun, default bulan berjalan (zona `Asia/Jakarta`).
- `yearly`: tahun berjalan; `period_month` null.
- Tidak ada tenggat, sehingga tidak ada status “terlambat”.

### 4.4 Siapa yang dihitung

Semua `employees.is_active = true` dengan NIP bukan akun sistem. Pegawai nonaktif tidak muncul di daftar maupun persentase.

## 5. Alur kerja

### 5.1 SKP bulanan (item dokumen)

1. Ketua Tim/Admin membuka **Kinerja Pegawai → Folder Dokumen → SKP Bulanan dan Tahunan, PPK per Tahun**.
2. Saat mengunggah dokumen, form menampilkan **Pegawai** dan **Bulan/Tahun** (wajib karena folder ini terhubung item monitoring).
3. Dokumen tersimpan dan status pegawai untuk bulan itu berubah menjadi **Sudah**.
4. Bila berkas dikumpulkan lewat jalur lain, pengelola memakai **Koreksi manual** di halaman detail (status + catatan).

### 5.2 Bukti Lapor SPT & Absensi (item dokumen)

Sama seperti SKP, dengan folder sumber berbeda:

- SPT: `pengumuman` → folder **Bukti Lapor SPT**, periode tahunan.
- Absensi: `kepegawaian` → folder **Absensi Pegawai**, periode bulanan.

### 5.3 JP tahunan (item angka)

1. Pegawai membuka Dashboard, melihat kartu **JP 2026 · 8/20** dan tombol **Ajukan JP**.
2. Modal berisi: nama kegiatan, tanggal kegiatan, jumlah JP, unggah bukti (PDF/JPG/PNG, maks. 10 MB), periode otomatis tahun berjalan.
3. Usulan tersimpan `pending`; pegawai dapat membatalkan usulan yang belum diverifikasi.
4. Pengelola membuka halaman detail → daftar usulan pending → **Setujui** (nilai boleh dikoreksi) atau **Tolak** (catatan wajib).
5. Setelah disetujui, baris `monitoring_entries` dibuat dan total JP pegawai bertambah.
6. Bila usulan memiliki berkas, berkas yang sama dicatat juga sebagai dokumen di folder sumber JP (**Kompetensi Pegawai**) dengan tag pegawai + tahun, sehingga bukti dapat ditelusuri dari modul Kepegawaian.
7. Pengelola juga dapat menambah entri JP langsung tanpa usulan (mis. data lama) melalui halaman detail.

## 6. Antarmuka

### 6.1 Dashboard

Section baru **Monitoring** di bawah KPI strip, hanya tampil bila ada item aktif dan pengguna berhak.

**Pengguna dengan `monitoring.view`:**

```text
Monitoring
┌ SKP Bulanan · Nov 2026 ─────────────┐  ┌ JP · 2026 ────────────────────┐
│ 18/24 sudah (75%)                   │  │ 14/32 memenuhi 20 JP           │
│ ████████████████░░░░░░              │  │ Rata-rata 11,4 JP              │
│ Belum: Jhoni, Rina, Ahmad (+3)      │  │ Belum: Jhoni 8/20, Rina 0/20   │
│                   [Lihat semua →]   │  │              [Lihat semua →]   │
└─────────────────────────────────────┘  └───────────────────────────────┘
```

- Kartu menampilkan agregat seluruh pegawai aktif (sesuai keputusan: Ketua Tim juga melihat semua).
- Daftar “Belum” dibatasi 3–5 nama + jumlah sisanya.
- **Lihat semua** menuju `/monitoring?item={slug}`.

**Pegawai tanpa `monitoring.view`:**

- Hanya kartu status pribadi per item aktif, mis. “SKP November: Belum diunggah” dengan tautan ke folder SKP.
- Item angka menampilkan progres pribadi dan tombol **Ajukan JP**.
- Tidak ada nama rekan lain dan tidak ada tautan **Lihat semua**.

Bila tidak ada item aktif, section disembunyikan tanpa placeholder kosong.

### 6.2 Halaman detail `/monitoring`

Route `monitoring.index`, middleware `can:monitoring.view`, komponen Livewire `MonitoringIndex`.

- Header: judul, filter **periode** (bulan/tahun), filter **tim**, pencarian nama/NIP.
- Tab/chip per item aktif; item terpilih dari query `?item=`.
- Ringkasan: jumlah sudah/belum, persentase, progress bar.
- Tabel: Nama, NIP, Tim, Status, Bukti (jumlah berkas + tautan), Aksi.
- Aksi per baris: **Koreksi** (item dokumen) atau **Tambah JP** (item angka).
- Panel **Usulan menunggu verifikasi** (item angka) dengan tombol Setujui/Tolak.
- Tombol **Kelola item** (hanya `monitoring.manage`): modal tambah/ubah/nonaktifkan item, atur urutan, ikon, warna, folder sumber, target, satuan.
- Tanpa tombol ekspor pada fase ini.

### 6.3 Form unggah folder

- Dua field tambahan muncul kondisional: **Pegawai** (select cari nama/NIP) dan **Periode** (bulan+tahun atau tahun saja).
- Field wajib saat folder termasuk sumber item monitoring aktif; tetap opsional di folder lain.
- Pada mode edit dokumen, field yang sama tampil agar dokumen lama dapat ditandai.

## 7. Hak akses

| Peran | monitoring.view | monitoring.manage | Catatan |
|---|---|---|---|
| Super Admin | ya | ya | sudah mencakup semua permission |
| Pimpinan | ya | tidak | melihat seluruh pegawai |
| Admin Kepegawaian | ya | ya | pengelola utama |
| Ketua Tim | ya | ya | dapat mengoreksi & memverifikasi |
| Pegawai | tidak | tidak | hanya status pribadi + ajukan JP |

- Permission ditambahkan ke `RbacSeeder` (idempoten) dan didaftarkan ke role di atas.
- Pegawai yang mengajukan JP tidak memerlukan `monitoring.view`; kepemilikan usulan selalu dipaksa ke `auth()->user()->employee_id`.
- Semua aksi mutate memeriksa izin di server (`authorize`), bukan hanya menyembunyikan tombol.

## 8. Kasus tepi

| Kasus | Perilaku |
|---|---|
| Dokumen dihapus | Status dokumen kembali otomatis; override tetap berlaku |
| Dokumen dipindah keluar folder sumber | Tidak lagi dihitung |
| Dokumen lama tanpa tag | Tidak dihitung sampai ditandai lewat edit |
| Pegawai nonaktif | Tidak muncul di daftar/agregat; data historis tetap tersimpan |
| Item dinonaktifkan | Kartu & tab disembunyikan; data tidak dihapus |
| Folder sumber dihapus | Item tetap ada, status jatuh ke Belum/override; halaman konfigurasi menandai folder tidak ditemukan |
| Usulan dobel | Diizinkan (kegiatan berbeda); pengelola dapat menolak salah satunya |
| Pegawai tanpa akun | Tetap dihitung; pengelola mengunggah dokumen atas namanya |
| Item angka tanpa usulan | Pengelola dapat menambah entri manual |
| JP melebihi target | Total tetap dijumlahkan; kartu menampilkan “terpenuhi” |
| Zona waktu | Semua periode memakai `Asia/Jakarta` |

## 9. Keamanan dan audit

- Validasi: `value` 0.01–1000, `period_year` 2000–2100, `period_month` 1–12, berkas `mimes:pdf,jpg,jpeg,png|max:10240`.
- Berkas disimpan lewat `StoreFile` yang sudah ada; tidak ada path dari input pengguna.
- Usulan JP hanya untuk pegawai aktif; pengelola memverifikasi usulan milik siapa pun.
- Setiap koreksi status, perubahan item, persetujuan/penolakan usulan dicatat lewat `AuditLogger` (aksi + objek terkait).
- Tidak ada data sensitif di log; pesan kesalahan memakai Bahasa Indonesia.
- Query tabel memakai eager loading dan agregasi SQL, bukan loop per pegawai.

## 10. Pengujian

**Unit**

- Perhitungan status dokumen: cocok periode, batas bulan, subfolder, override menang atas otomatis.
- Akumulasi JP: penjumlahan entri, target, pending tidak dihitung.

**Feature**

- Akses: pegawai ditolak di `/monitoring`; Pimpinan/Ketua Tim/Admin boleh; tombol kelola hanya untuk `monitoring.manage`.
- Dashboard: kartu agregat untuk `monitoring.view`, kartu pribadi tanpa nama rekan untuk pegawai, section tersembunyi bila tidak ada item aktif.
- CRUD item: validasi wajib, folder sumber harus milik modul yang sesuai, nonaktif menyembunyikan kartu.
- Form unggah: field pegawai/periode wajib pada folder termonitor, opsional di folder lain; dokumen lama dapat ditandai.
- Koreksi manual: mengubah status, catatan tersimpan, override bertahan saat dokumen dihapus.
- JP: pengajuan pegawai tersimpan pending, tidak menambah total; setujui menambah entri + mirror dokumen; tolak dengan catatan; pegawai tidak bisa mengajukan atas nama orang lain; batalkan usulan pending.
- Perhitungan agregat hanya menghitung pegawai aktif dan mengecualikan akun sistem.

## 11. Di luar ruang lingkup fase ini

- Ekspor Excel/CSV.
- Tenggat dan status terlambat.
- Pengingat otomatis email/WhatsApp; hanya tampilan di Dashboard.
- Penilaian tim/unit sebagai peserta (peserta selalu individu).
- Riwayat versi konfigurasi item.
- Faceted search folder dokumen (poin 2 rapat, dikerjakan terpisah).

## 12. Rencana rilis

1. Branch `feat/monitoring-kepatuhan`, tanpa push langsung ke `main`.
2. Migrasi + seeder permission + seeder item bawaan (idempoten berdasarkan `slug`).
3. Build aset (`npm run build`) dan sertakan `public/build` saat deploy.
4. Di produksi: `php artisan migrate --force`, `php artisan db:seed --class=RbacSeeder --force`, `php artisan db:seed --class=MonitoringItemSeeder --force`, lalu `php artisan optimize:clear && php artisan optimize`.
5. Verifikasi: `/login` 200, `/monitoring` sesuai hak akses, kartu Dashboard muncul, unggah dokumen bertag menaikkan status, usulan JP dapat disetujui.
6. Rollback: migrasi `down` untuk tabel baru; kolom `module_documents` nullable sehingga aman ditinggalkan.
