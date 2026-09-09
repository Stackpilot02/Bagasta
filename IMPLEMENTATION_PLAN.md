# BAGASTA — Implementation Plan

**Tagline:** Satu Portal, Semua Layanan  
**Produk:** Portal Layanan Internal BPS Kabupaten Padang Lawas  
**Versi:** 1.0  
**Tanggal:** September 2026

---

## 1. Tujuan Dokumen

Dokumen ini menerjemahkan `PRD.md`, `desain.md`, `architecture.md`, `Rules.md`, dan `Schema.md` menjadi rencana implementasi teknis yang dapat langsung digunakan sebagai panduan development BAGASTA.

BAGASTA dibangun sebagai **modular monolith**: satu aplikasi dan satu deployment, tetapi setiap domain dipisahkan secara logis agar mudah dikembangkan, diuji, dan dirawat.

Prinsip utama implementasi:

1. Tidak menduplikasi aplikasi resmi BPS pusat.
2. Satu master data digunakan lintas modul.
3. Fitur yang paling mendasar dibangun lebih dahulu agar modul berikutnya tidak membuat struktur data ganda.
4. Seluruh modul BAGASTA 1.0 tetap masuk scope; fase hanya menentukan urutan pengerjaan.
5. UI utama untuk pegawai dibuat custom sesuai `desain.md`; Filament digunakan terutama untuk panel administrasi/back-office.
6. Semua perubahan penting harus memiliki audit trail.
7. Dokumen Word dan bukti dukung merupakan first-class feature, bukan fitur tambahan di akhir project.

---

## 2. Stack Teknis Final

### Backend
- **Laravel 13**
- **PHP 8.3+**

### Frontend portal utama
- **Blade**
- **Livewire 4**
- **Tailwind CSS 4**
- Alpine.js hanya untuk interaksi ringan yang tidak perlu menjadi Livewire component.

### Back-office / Admin Panel
- **Filament 5**

Filament digunakan untuk:
- master pegawai;
- master tim/unit;
- master sasaran strategis;
- master IKU;
- master anggaran;
- master BMN/persediaan;
- user & permission;
- konfigurasi aplikasi;
- maintenance data yang bersifat administratif.

Portal pegawai **tidak dibuat seluruhnya dengan tampilan default Filament**. Halaman Dashboard, Kinerja, Keuangan, Arsip, Dokumentasi, Helpdesk, dan My BAGASTA menggunakan UI custom agar identitas BAGASTA tetap kuat.

### Database
- **PostgreSQL 16+** direkomendasikan.
- MySQL 8+ dapat digunakan bila environment server mengharuskan.

### Package utama
- `spatie/laravel-permission` — RBAC.
- `phpoffice/phpword` — DOCX generator.
- `spatie/laravel-activitylog` atau audit implementation internal — audit trail.
- Laravel Filesystem — abstraction file storage.
- Laravel Queue — job document generation, ZIP, import/export, dan task berat.

### Storage
Tahap awal:
- local private storage pada server.

Desain harus tetap kompatibel dengan:
- MinIO;
- Amazon S3;
- storage S3-compatible lainnya.

File bukti dukung, arsip, dokumentasi internal, dan dokumen pegawai **tidak disimpan di public directory**.

---

## 3. Strategi Implementasi

Urutan development mengikuti dependency antarmodul:

```text
FOUNDATION
   ↓
MASTER DATA
   ↓
CORE PLATFORM
   ↓
KINERJA + KEUANGAN
   ↓
ADMINISTRASI
   ↓
ASET & PERLENGKAPAN
   ↓
INFORMASI & LAYANAN
   ↓
GENERATOR + REPORTING
   ↓
HARDENING & GO-LIVE
```

Tidak berarti BAGASTA dirilis per fase. Seluruh fase merupakan penyelesaian BAGASTA 1.0.

---

# PHASE 0 — Project Bootstrap

## 0.1 Repository

Buat repository:

```text
bagasta/
```

Branch utama:

```text
main
```

Development menggunakan feature branch, contoh:

```text
feature/performance-module
feature/finance-dashboard
feature/bmn
fix/performance-word-export
```

## 0.2 Bootstrap Laravel

Inisialisasi:

- Laravel 13;
- environment development;
- PostgreSQL;
- Vite;
- Tailwind CSS;
- Livewire 4;
- Filament 5.

## 0.3 Environment

Siapkan konfigurasi minimal:

```text
APP_NAME=BAGASTA
APP_ENV=local
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
```

Timezone database dan aplikasi harus konsisten dengan `Asia/Jakarta` pada layer display/business rules.

## 0.4 Coding Standards

Sebelum development fitur:

- Laravel Pint;
- PHPUnit/Pest sesuai pilihan tim;
- `.editorconfig`;
- `.env.example`;
- convention nama branch/commit;
- base CI untuk test dan lint.

### Definition of Done Phase 0

- aplikasi berjalan secara lokal;
- database tersambung;
- authentication skeleton siap;
- Livewire bekerja;
- Filament admin dapat dibuka;
- test pipeline berjalan.

---

# PHASE 1 — Foundation & Identity

## 1.1 Authentication

Implementasi:

- login username/NIP + password;
- logout;
- reset password oleh admin;
- optional force password change saat first login;
- session timeout yang dapat dikonfigurasi.

Tidak perlu social login untuk BAGASTA 1.0.

## 1.2 Users

Pisahkan:

```text
users
employees
```

Alasan:
- tidak semua record pegawai harus otomatis memiliki akun aktif;
- akun dapat dinonaktifkan tanpa menghapus histori pegawai;
- histori dokumen tetap aman ketika pegawai mutasi/pensiun.

Hubungan:

```text
users.employee_id -> employees.id
```

## 1.3 Role & Permission

Role awal:

- Pegawai
- Ketua Tim
- Admin Kepegawaian
- Admin Keuangan
- Admin BMN
- Admin Perlengkapan/Rumah Tangga
- Admin Perencanaan & Hukum
- Admin Persuratan/Arsip
- Admin Dokumentasi
- Pimpinan
- Super Admin

Permission tetap granular.

## 1.4 Audit Log

Minimal audit:

- login;
- create;
- update;
- delete;
- upload;
- download file sensitif;
- perubahan master;
- perubahan user/permission;
- generate dokumen.

Audit log tidak boleh dapat diedit melalui UI biasa.

### Definition of Done Phase 1

- user dapat login;
- permission bekerja;
- employee dapat dihubungkan dengan user;
- unauthorized route menghasilkan 403;
- audit penting tercatat.

---

# PHASE 2 — Master Data

Master data dibangun sebelum modul bisnis.

## 2.1 Pegawai

Data utama:

- NIP;
- nama;
- jabatan;
- pangkat;
- golongan;
- unit/tim;
- email;
- nomor HP bila dibutuhkan;
- status aktif.

Jangan menyimpan data sensitif yang tidak benar-benar diperlukan BAGASTA.

## 2.2 Tim/Unit

Entitas:

```text
teams
team_memberships
```

Dukung histori ketua tim dan anggota bila struktur dapat berubah per tahun.

## 2.3 Tahun Kerja

Master tahun dipakai oleh:

- kinerja;
- keuangan;
- kegiatan;
- reporting.

## 2.4 Master Kinerja

### Sasaran Strategis

```text
strategic_objectives
```

Field minimal:

- `id`
- `year`
- `code`
- `name`
- `sort_order`
- `is_active`

### IKU

```text
performance_indicators
```

Field minimal:

- `id`
- `strategic_objective_id`
- `code`
- `name`
- `sort_order`
- `is_active`

Hubungan wajib:

```text
No/Kode -> Sasaran Strategis -> IKU
```

IKU tidak boleh dipilih di luar Sasaran Strategis terkait.

### UX Dropdown

1. user memilih No/Kode/Sasaran;
2. BAGASTA mengisi/menampilkan sasaran strategis terkait;
3. dropdown IKU hanya menampilkan IKU milik sasaran tersebut.

Jika satu kode identik dengan satu sasaran, UI boleh menampilkan kode sebagai pilihan utama dan nama sasaran sebagai secondary text.

### Definition of Done Phase 2

- seluruh master dapat dikelola admin;
- kode sasaran unik per tahun;
- kode IKU terikat ke sasaran;
- inactive master tidak tampil pada input baru;
- data lama tetap dapat dibaca walau master sudah inactive.

---

# PHASE 3 — Core Portal

## 3.1 App Shell

Bangun shell UI custom:

- sidebar;
- topbar;
- global search placeholder;
- notification button;
- profile menu;
- responsive drawer untuk mobile.

Gunakan token desain dari `desain.md`.

## 3.2 Dashboard Pegawai

Komponen:

- greeting;
- quick access / My BAGASTA;
- agenda;
- pengumuman;
- dokumen terbaru sesuai permission;
- shortcut aplikasi pusat.

## 3.3 Dashboard Pimpinan

Widget awal:

- ringkasan pagu;
- realisasi;
- revisi terakhir;
- monitoring lembar kerja triwulanan;
- statistik BMN;
- agenda;
- layanan internal.

## 3.4 Notification Foundation

Buat struktur notification internal terlebih dahulu meskipun belum semua modul menggunakannya.

Notifikasi harus mendukung deep link ke record terkait.

---

# PHASE 4 — Modul Kinerja Pegawai

Modul ini adalah salah satu prioritas BAGASTA 1.0.

## 4.1 Scope Final

> **Kinerja Pegawai → Lembar Kerja Triwulanan berbasis tabel, dengan master Sasaran Strategis & IKU yang saling terkait, bukti dukung, PIC tindak lanjut, serta export Word.**

Tidak ada status workflow seperti draft/submitted/approved/final.

## 4.2 Header Lembar Kerja

Entitas:

```text
quarterly_work_sheets
```

Data:

- tahun;
- triwulan I–IV;
- ketua tim;
- tim;
- timestamps.

Constraint:

```text
UNIQUE(year, quarter, team_id, team_leader_id)
```

Constraint dapat disesuaikan apabila satu ketua tim dapat memiliki lebih dari satu lembar untuk tim yang sama.

## 4.3 Detail Isian

Entitas:

```text
quarterly_work_sheet_items
```

Field bisnis:

- IKU;
- aktivitas yang dilakukan di TW;
- kendala yang dihadapi;
- solusi yang dilakukan;
- rencana tindak lanjut;
- batas waktu tindak lanjut.

No/Kode dan Sasaran Strategis tidak disimpan ulang sebagai teks utama jika sudah dapat diperoleh dari relasi IKU. Snapshot dapat dibuat saat export apabila dibutuhkan untuk histori.

## 4.4 PIC Tindak Lanjut

Gunakan many-to-many:

```text
quarterly_item_pics
```

Satu item dapat memiliki:

- satu PIC;
- beberapa PIC.

PIC diambil dari master pegawai aktif.

## 4.5 Bukti Dukung

Entitas:

```text
quarterly_item_evidences
```

Satu detail dapat memiliki banyak bukti.

Jenis yang diperbolehkan secara configurable:

- PDF;
- DOCX;
- XLSX;
- JPG/JPEG;
- PNG;
- ZIP bila disetujui admin;
- URL/link bila dibutuhkan.

Setiap file menyimpan:

- display name;
- original filename;
- storage path;
- MIME type;
- size;
- uploader;
- timestamp.

## 4.6 Tampilan Tabel

Semua yang sudah diisi Ketua Tim **wajib langsung tampil dalam tabel**.

Kolom:

```text
No/Kode
Sasaran Strategis
IKU
Aktivitas di TW
Kendala
Solusi
Rencana Tindak Lanjut
PIC
Batas Waktu
Bukti Dukung
Aksi
```

Fitur tabel:

- filter tahun;
- filter triwulan;
- filter ketua tim untuk role yang berhak;
- filter sasaran strategis;
- filter IKU;
- search;
- pagination;
- edit;
- delete dengan confirmation;
- preview bukti;
- download bukti;
- download Word.

Text panjang ditampilkan dengan line-clamp. Full content tersedia via drawer/modal/detail panel agar tabel tidak menjadi horizontal chaos.

## 4.7 View Hak Akses

### Ketua Tim
Default melihat lembar kerja timnya sendiri.

### Pimpinan / role dengan permission
Dapat melihat seluruh ketua tim melalui tabel ringkas dan detail.

### Admin Master Kinerja
Mengelola Sasaran Strategis dan IKU tetapi tidak otomatis mendapat permission edit lembar kerja Ketua Tim kecuali diberikan eksplisit.

## 4.8 Word Export

Gunakan PHPWord + template DOCX resmi.

Output mencakup seluruh item:

- header tahun/triwulan/ketua tim;
- No/Kode;
- Sasaran Strategis;
- IKU;
- aktivitas;
- kendala;
- solusi;
- rencana tindak lanjut;
- PIC;
- batas waktu;
- bukti dukung.

Strategi bukti:

- gambar dapat dimasukkan ke lampiran Word;
- file non-gambar direferensikan pada daftar lampiran;
- sediakan `Download Paket Lengkap` untuk DOCX + semua bukti dalam ZIP.

Untuk file besar, ZIP dibuat melalui queue job.

## 4.9 Validation

Minimal:

- tahun valid;
- triwulan 1–4;
- IKU wajib berasal dari Sasaran Strategis terkait;
- aktivitas wajib;
- PIC harus employee aktif/valid;
- tanggal deadline valid;
- evidence harus memenuhi MIME dan ukuran maksimum.

## 4.10 Test Wajib

Feature test:

- ketua tim membuat item;
- dependent dropdown benar;
- user tidak dapat memilih IKU milik sasaran lain;
- multi-PIC tersimpan;
- multi-evidence tersimpan;
- data tampil di tabel setelah save;
- edit/delete sesuai permission;
- Word berisi seluruh record yang benar;
- unauthorized user tidak dapat mengakses data tim lain.

---

# PHASE 5 — Modul Keuangan / Transparansi Anggaran

## 5.1 Tujuan

Memberikan transparansi internal mengenai:

- pagu awal;
- pagu setelah revisi;
- histori revisi;
- realisasi;
- sisa anggaran;
- persentase realisasi;
- breakdown program/kegiatan/akun sesuai data yang tersedia.

BAGASTA tidak menggantikan aplikasi keuangan resmi.

## 5.2 Struktur Data

Minimal:

```text
budget_periods
budget_items
budget_revisions
budget_realizations
budget_documents
```

Semua nominal menggunakan DECIMAL/NUMERIC, bukan float.

## 5.3 Dashboard Keuangan

Cards:

- Pagu Awal;
- Pagu Setelah Revisi;
- Realisasi;
- Sisa Anggaran;
- % Realisasi.

Visual:

- progress bar;
- tren realisasi bila data periode tersedia;
- tabel histori revisi;
- breakdown kegiatan/akun.

## 5.4 Import Data

Bila sumber awal masih Excel:

- buat import template resmi;
- preview sebelum commit;
- validasi nominal;
- tampilkan baris error;
- gunakan database transaction.

Jangan membuat admin mengetik ratusan baris manual jika sumber sudah berupa file terstruktur.

## 5.5 Transparansi

Permission `keuangan.view` boleh diberikan luas untuk kebutuhan transparansi internal, sedangkan `keuangan.manage` hanya untuk pengelola.

Nominal yang dianggap sensitif dapat ditandai dan dibatasi melalui permission tambahan bila kemudian dibutuhkan.

---

# PHASE 6 — Kepegawaian

Scope BAGASTA:

- data pegawai;
- direktori;
- dokumen internal;
- reminder administratif;
- shortcut aplikasi BPS pusat.

**Tidak membangun cuti.**

Fitur shortcut eksternal dikelola dari konfigurasi agar URL tidak hard-coded dalam view.

---

# PHASE 7 — Persuratan, Arsip, Perencanaan & Hukum

## 7.1 Persuratan

- surat masuk;
- surat keluar;
- disposisi bila tetap dibutuhkan;
- file surat;
- pencarian;
- tracking sederhana.

## 7.2 Arsip

- klasifikasi;
- metadata;
- file;
- tag;
- pencarian;
- permission per kategori bila dibutuhkan.

Arsip bukan sekadar tabel file. Metadata harus searchable.

## 7.3 Perencanaan & Hukum

Repository:

- SOP;
- SK;
- surat edaran;
- dokumen perencanaan;
- dokumen hukum;
- versi dokumen;
- status dokumen aktif.

---

# PHASE 8 — BMN dan Perlengkapan & Rumah Tangga

## 8.1 BMN

- master aset;
- NUP;
- merk/tipe;
- lokasi;
- penanggung jawab;
- kondisi;
- foto;
- histori perubahan;
- QR code.

QR code membuka halaman internal aset sesuai permission.

## 8.2 Persediaan

- master barang;
- stok;
- stock movement;
- permintaan;
- pengeluaran;
- minimum stock alert.

Jangan menyimpan stok hanya sebagai angka yang diedit langsung. Setiap perubahan idealnya berasal dari movement agar histori dapat diaudit.

## 8.3 Rumah Tangga

Dapat mencakup:

- kendaraan;
- ruangan;
- fasilitas;
- maintenance;
- perbaikan.

Implementasi detail mengikuti kebutuhan final unit umum.

---

# PHASE 9 — Dokumentasi Kegiatan

Gunakan konsep **activity-centric**.

Entitas kegiatan menjadi penghubung:

```text
activity
  ├── foto
  ├── video/link
  ├── surat tugas
  ├── daftar hadir
  ├── laporan
  └── dokumen lain
```

Fitur:

- album kegiatan;
- upload multi-file;
- cover image;
- tanggal/lokasi;
- deskripsi;
- uploader;
- tagging;
- search.

Foto asli sebaiknya disimpan; thumbnail dibuat untuk gallery.

---

# PHASE 10 — BAGASTA Generator

## 10.1 Framework Generator

Jangan menulis generator sebagai halaman terpisah tanpa pola.

Buat abstraction:

```text
DocumentTemplate
DocumentGenerator
GeneratedDocument
```

Template memiliki:

- kode;
- nama;
- file template DOCX;
- versi;
- status aktif;
- mapping placeholder.

## 10.2 Generator Laporan Lembur

Prioritas pertama:

- input pegawai;
- tanggal;
- jam;
- kegiatan;
- uraian;
- optional bukti;
- generate DOCX.

Setelah fondasi stabil, generator yang sama dapat digunakan untuk:

- surat tugas;
- daftar hadir;
- berita acara;
- memo;
- laporan kegiatan;
- form peminjaman BMN.

---

# PHASE 11 — Agenda, Pengumuman, Helpdesk, Pusat Dokumen

## Agenda

- calendar view;
- event category;
- target audience;
- link kegiatan bila terkait.

## Pengumuman

- title;
- content;
- priority;
- publish window;
- target role/team.

## Helpdesk

- ticket number;
- category;
- reporter;
- assigned user;
- description;
- attachment;
- timestamps.

Status untuk helpdesk diperbolehkan karena secara domain memang dibutuhkan, berbeda dengan Lembar Kerja Kinerja yang sengaja tidak menggunakan status workflow.

## Pusat Dokumen

- template;
- form;
- panduan;
- SOP;
- asset branding;
- versioning sederhana.

---

# PHASE 12 — Global Search

Implementasi tahap pertama menggunakan PostgreSQL search / query terstruktur.

Search domain:

- pegawai;
- arsip;
- surat;
- kegiatan;
- dokumentasi;
- dokumen;
- BMN.

Tidak perlu Elasticsearch/OpenSearch pada BAGASTA 1.0 kecuali volume data membuktikan kebutuhan.

---

# PHASE 13 — Reporting

Laporan lintas modul:

- rekap kinerja per triwulan;
- rekap anggaran;
- daftar BMN;
- stok persediaan;
- ticket helpdesk;
- dokumentasi kegiatan;
- audit administratif tertentu.

Export:

- Excel untuk data tabular;
- DOCX untuk dokumen formal;
- PDF bila benar-benar diperlukan.

---

# PHASE 14 — Security Hardening

Checklist minimum:

- HTTPS;
- secure cookie;
- CSRF protection;
- rate limiting login;
- password hashing Laravel default;
- authorization policy di setiap resource;
- private storage;
- signed/authorized download route;
- MIME validation;
- file size validation;
- executable upload blocked;
- filename randomization di storage;
- audit akses file sensitif;
- backup terenkripsi bila memungkinkan;
- production debug off;
- `.env` tidak pernah masuk repository.

Setiap endpoint harus diasumsikan dapat dipanggil langsung; menyembunyikan tombol di UI bukan authorization.

---

# PHASE 15 — Backup & Disaster Recovery

Minimal:

### Database
- backup harian;
- retention harian/mingguan/bulanan sesuai storage;
- restore test berkala.

### File
Backup:

- arsip;
- bukti dukung;
- dokumentasi;
- template Word;
- generated documents bila dipertahankan.

Backup dinyatakan valid hanya setelah pernah diuji restore.

---

# PHASE 16 — Testing Strategy

## Unit Test

Untuk:

- calculation;
- services;
- document mapping;
- helper bisnis.

## Feature Test

Prioritas:

- auth;
- authorization;
- kinerja;
- keuangan;
- uploads;
- generators;
- BMN;
- persediaan.

## Browser / E2E

Minimal critical flows:

1. login Ketua Tim;
2. input lembar kerja;
3. upload bukti;
4. lihat tabel;
5. export Word;
6. admin update anggaran;
7. pegawai melihat transparansi anggaran.

## User Acceptance Test

UAT dilakukan per domain dengan user sebenarnya:

- Ketua Tim → Kinerja;
- Bagian Umum/Keuangan → Anggaran;
- pengelola BMN → BMN;
- admin arsip → Arsip;
- pimpinan → Dashboard.

---

# PHASE 17 — UI Quality Gate

Sebelum halaman dinyatakan selesai:

- mengikuti color token BAGASTA;
- tidak menggunakan gradient/decorative cards berlebihan;
- hierarchy jelas;
- maksimal satu primary action dominan per area;
- tabel readable;
- empty state informatif;
- loading state jelas;
- error state jelas;
- keyboard focus terlihat;
- responsive minimal desktop 1366px dan mobile 390px;
- tidak ada layout overflow tanpa alasan.

UI portal utama tidak boleh terlihat seperti admin template generik.

---

# PHASE 18 — Deployment

## Recommended Production Shape

```text
Internet / LAN / VPN
       │
       ▼
   HTTPS Proxy
       │
       ▼
 Nginx + PHP-FPM
       │
       ├── Laravel Web
       ├── Queue Worker
       ├── Scheduler
       │
       ├── PostgreSQL
       └── Private File Storage
```

Untuk deployment kantor dengan satu server, seluruh komponen dapat berada pada satu VM/server dengan backup di media/server berbeda.

Jika hanya dapat diakses internal, tetap gunakan HTTPS.

## Scheduler

Laravel scheduler digunakan untuk:

- reminder;
- cleanup temp file;
- scheduled backup hook;
- notification maintenance;
- deadline checks.

---

# PHASE 19 — Seed & Migration Data

Sebelum go-live:

1. import pegawai;
2. import tim;
3. import Sasaran Strategis;
4. import IKU;
5. import data anggaran awal;
6. import BMN jika dibutuhkan;
7. buat user;
8. assign role;
9. verifikasi sample data.

Import harus idempotent atau memiliki mekanisme mencegah duplicate.

---

# PHASE 20 — Go-Live Checklist

- [ ] Production `.env` benar.
- [ ] HTTPS aktif.
- [ ] Debug off.
- [ ] Queue worker aktif.
- [ ] Scheduler aktif.
- [ ] Database migrated.
- [ ] Role/permission verified.
- [ ] Super admin account aman.
- [ ] Backup aktif.
- [ ] Restore test berhasil.
- [ ] Upload/download file diuji.
- [ ] Word generator diuji pada Microsoft Word/LibreOffice bila perlu kompatibilitas.
- [ ] Kinerja dependent dropdown diuji.
- [ ] Kinerja export Word diuji.
- [ ] Dashboard keuangan tervalidasi pengelola.
- [ ] Mobile basic test selesai.
- [ ] Audit log berjalan.
- [ ] User guide singkat tersedia.

---

# 21. Prioritas Development Praktis

Jika dikerjakan dengan AI coding agent/Codex, gunakan urutan task berikut agar perubahan tetap mudah direview:

```text
01 Bootstrap Laravel + PostgreSQL
02 Auth + User + Employee
03 RBAC
04 Base UI / Design System
05 Master Team / Position / Rank / Year
06 Master Sasaran Strategis
07 Master IKU + dependent relation
08 Quarterly Work Sheet header
09 Quarterly Work Sheet detail form
10 Multi PIC
11 Evidence upload
12 Kinerja table + filters
13 Word export
14 ZIP evidence export
15 Kinerja tests
16 Finance schema
17 Finance import
18 Finance dashboard
19 Finance tests
20 Employee portal
21 Archive / Correspondence
22 BMN
23 Supply
24 Documentation
25 Generator framework
26 Overtime generator
27 Agenda / Announcement
28 Helpdesk
29 Global search
30 Executive dashboard
31 Audit/reporting hardening
32 Security review
33 UAT fixes
34 Production deployment
```

Satu task idealnya menghasilkan commit/review unit yang cukup kecil.

---

# 22. Aturan untuk AI Coding Agent

Ketika BAGASTA dikembangkan menggunakan Codex/AI agent:

1. Baca `PRD.md`, `desain.md`, `architecture.md`, `Rules.md`, `Schema.md`, dan `IMPLEMENTATION_PLAN.md` sebelum membuat fitur besar.
2. Jangan mengubah business rule tanpa instruksi eksplisit.
3. Jangan menambahkan status workflow pada Kinerja Pegawai.
4. Jangan membuat fitur cuti lokal.
5. No/Kode → Sasaran Strategis → IKU wajib dependent.
6. Semua isian Ketua Tim wajib tampil di tabel.
7. Jangan menyimpan nominal sebagai float.
8. Jangan menyimpan file private di `public/`.
9. Jangan menaruh authorization hanya di frontend.
10. Jangan memasukkan business logic besar ke Livewire component.
11. Jangan menggunakan Filament sebagai tampilan portal utama jika hasilnya menghilangkan design identity BAGASTA.
12. Setiap migration wajib memiliki foreign key/index relevan.
13. Setiap fitur kritikal wajib memiliki test.
14. Jangan melakukan refactor lintas-domain yang tidak diperlukan oleh task.
15. Jika blueprint dan implementasi existing bertentangan, laporkan conflict sebelum membuat asumsi besar.

---

# 23. Deliverable BAGASTA 1.0

BAGASTA 1.0 dianggap lengkap ketika tersedia:

### Platform
- Login
- User & Role
- Master Pegawai
- Audit Log
- Dashboard
- My BAGASTA

### Kinerja
- Master Sasaran Strategis
- Master IKU
- dependent selector
- Lembar Kerja Triwulanan
- multi-PIC
- multi-bukti
- tabel seluruh isian
- Word export
- ZIP evidence export

### Keuangan
- Pagu
- Revisi
- Realisasi
- Sisa
- Dashboard transparansi
- histori revisi
- breakdown anggaran

### Administrasi
- Kepegawaian internal
- Persuratan
- Arsip
- Perencanaan & Hukum

### Aset & Operasional
- BMN
- Persediaan
- Perlengkapan & Rumah Tangga

### Informasi & Service
- Dokumentasi Kegiatan
- Pusat Dokumen
- Agenda
- Pengumuman
- Helpdesk

### Automation
- BAGASTA Generator
- Laporan Lembur
- fondasi template document generator

### Technical
- responsive UI
- private file storage
- test suite critical flow
- backup
- production deployment

---

# 24. Keputusan Arsitektur Final

Untuk BAGASTA 1.0:

```text
Laravel 13
    +
Livewire 4
    +
Tailwind CSS 4
    +
Filament 5 (back-office only)
    +
PostgreSQL 16+
    +
PHPWord
    +
Laravel Queue
```

Pendekatan: **Modular Monolith**.

Tidak menggunakan microservices, SPA React terpisah, Elasticsearch, atau message broker kompleks pada versi awal kecuali muncul kebutuhan nyata berdasarkan beban produksi.

---

## 25. Next Technical Milestone

Setelah dokumen ini, milestone implementasi pertama adalah:

> **Foundation Sprint:** bootstrap Laravel, authentication, RBAC, master pegawai/tim/tahun, design system BAGASTA, dan skeleton modul Kinerja.

Setelah foundation lolos review, prioritas domain pertama adalah **Kinerja Pegawai**, kemudian **Transparansi Anggaran**, karena keduanya sudah memiliki kebutuhan bisnis paling konkret.
