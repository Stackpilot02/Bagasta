# BAGASTA — Product Requirements Document

**Tagline:** Satu Portal, Semua Layanan  
**Produk:** Portal Layanan Internal BPS Kabupaten Padang Lawas  
**Versi:** Blueprint 1.0  
**Tanggal:** September 2026

---

## 1. Ringkasan Produk

BAGASTA adalah portal layanan internal terpadu BPS Kabupaten Padang Lawas. BAGASTA tidak dimaksudkan untuk menggantikan aplikasi resmi BPS yang telah disediakan oleh pusat, melainkan menjadi rumah digital untuk integrasi layanan, administrasi internal, transparansi, monitoring, dokumentasi, otomasi dokumen, dan layanan pendukung yang belum terakomodasi oleh aplikasi pusat.

Filosofi BAGASTA adalah **satu akun, satu portal, satu data induk, banyak layanan**.

---

## 2. Tujuan Produk

1. Menyatukan layanan internal kantor dalam satu portal.
2. Mengurangi duplikasi data dan input berulang.
3. Mempercepat akses informasi administrasi internal.
4. Meningkatkan transparansi anggaran.
5. Mempermudah monitoring kinerja ketua tim per triwulan.
6. Menyediakan repository dokumen dan arsip yang terstruktur.
7. Mengotomasi pembuatan dokumen rutin seperti laporan lembur.
8. Menjadi pintu masuk menuju aplikasi BPS pusat yang relevan.
9. Menyediakan audit trail terhadap aktivitas penting.
10. Menyediakan fondasi modular agar fitur dapat berkembang tanpa mengubah inti sistem.

---

## 3. Prinsip Produk

- **Tidak menduplikasi aplikasi pusat.** Jika suatu layanan telah memiliki aplikasi resmi BPS, BAGASTA cukup menyediakan integrasi, shortcut, atau informasi pendukung.
- **Single Source of Truth.** Data pegawai, kegiatan, unit/tim, dokumen, dan master lain disimpan sekali dan dipakai lintas modul.
- **Role Based Access Control.** Pengguna hanya melihat dan mengelola data sesuai kewenangannya.
- **Responsive.** Optimal untuk desktop kantor dan tetap nyaman digunakan dari ponsel.
- **Auditability.** Perubahan penting dicatat.
- **Practical-first.** Fitur dibuat untuk kebutuhan kerja riil, bukan sekadar memperbanyak menu.

---

## 4. Pengguna dan Role

### 4.1 Role Utama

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

### 4.2 Model Permission

Role tidak di-hardcode. Sistem menggunakan permission granular seperti:

- `pegawai.view`
- `pegawai.manage`
- `keuangan.view`
- `keuangan.manage`
- `kinerja.view_own`
- `kinerja.view_all`
- `kinerja.manage_master`
- `bmn.manage`
- `arsip.upload`
- `arsip.delete`
- `generator.use`
- `system.manage_users`

---

## 5. Modul BAGASTA

### 5.1 Dashboard

Dashboard personal dan dashboard pimpinan.

**Pegawai melihat:**
- agenda terdekat;
- pengumuman;
- quick access;
- dokumen terbaru;
- layanan pribadi;
- notifikasi.

**Pimpinan melihat:**
- ringkasan anggaran;
- kinerja triwulanan;
- statistik BMN;
- layanan/helpdesk;
- agenda kantor;
- indikator administratif penting.

**Dashboard Eksekutif (Perbaikan, Desember 2026):**
- panel Pagu & Realisasi pada baris hero (pagu, sisa, persentase), ditampilkan hanya saat data anggaran tersedia;
- rangkaian KPI utama di baris terlengkap: Pegawai Aktif, Arsip Digital, Template Aktif, Agenda Hari Ini, Entri Kinerja, Komposisi Pegawai;
- baris utama dengan kolom kiri (Panel Komposisi Pegawai — PNS/PPPK/CPNS/Lainnya — plus Panel Akses Cepat 7 Modul Prioritas) dan kolom kanan (Panel Agenda Hari Ini — data riil dari `agenda_events` untuk hari ini, Panel Pengumuman Terbaru — data riil dari `announcements` yang terbit dan belum expired);
- sapaan sambutan khusus pengguna (nama pegawai, jika tersedia);
- tidak ada kemampuan grafik baru, tetap tanpa dependensi library tambahan;
- data pegawai riil dari `Daftar Pegawai KONDISI MEI 2026.xls` (konversi ke xlsx, seeder baru `EmployeeMei2026Seeder`);
- impor pegawai tidak membuat akun login baru (file tersebut tidak memiliki kolom email).

---

### 5.2 Kepegawaian

BAGASTA tidak membangun fitur cuti karena telah tersedia pada aplikasi BPS pusat.

Fitur:
- data induk pegawai;
- direktori pegawai;
- jabatan, pangkat, golongan, unit/tim;
- dokumen kepegawaian internal;
- reminder KGB, kenaikan pangkat, pensiun, dan masa berlaku dokumen;
- shortcut menuju aplikasi kepegawaian pusat.

---

### 5.3 Keuangan — Transparansi Anggaran

Tujuan utama: memberikan transparansi internal terkait kondisi anggaran.

Fitur:
- dashboard pagu;
- pagu awal;
- pagu setelah revisi;
- riwayat revisi;
- realisasi;
- sisa anggaran;
- persentase realisasi;
- rincian per program/kegiatan;
- rincian per akun;
- dokumen revisi;
- tren realisasi;
- export laporan.

Catatan: BAGASTA tidak menggantikan sistem resmi pengelolaan keuangan negara.

---

### 5.4 Kinerja Pegawai — Lembar Kerja Triwulanan

**Modul ini ditetapkan sebagai fitur inti BAGASTA.**

#### Tujuan
Memindahkan proses Lembar Kerja Triwulanan Ketua Tim dari spreadsheet ke sistem terstruktur yang mudah diisi, dimonitor, dicari, dan diekspor ke Word.

#### Struktur Isian
- Tahun
- Triwulan
- Ketua Tim
- No/Kode
- Sasaran Strategis
- IKU
- Aktivitas yang dilakukan di TW
- Kendala yang dihadapi
- Solusi yang dilakukan
- Rencana tindak lanjut
- PIC tindak lanjut
- Batas waktu tindak lanjut
- Bukti dukung

#### Relasi Kode → Sasaran Strategis → IKU
Ketiga elemen harus saling terkait.

Alur input:
1. Pengguna memilih No/Kode.
2. Sistem memfilter Sasaran Strategis yang terkait.
3. Setelah Sasaran dipilih, sistem memfilter IKU yang valid.

Pengguna tidak boleh memasangkan kode, sasaran, dan IKU yang tidak memiliki relasi pada master database.

#### Tampilan Tabel
Semua isian Ketua Tim langsung tampil dalam tabel setelah disimpan.

Kolom utama:
- No/Kode
- Sasaran Strategis
- IKU
- Aktivitas
- Kendala
- Solusi
- Rencana Tindak Lanjut
- PIC
- Batas Waktu
- Bukti Dukung
- Aksi

Fitur tabel:
- search;
- filter tahun;
- filter triwulan;
- filter ketua tim;
- filter sasaran;
- filter IKU;
- sorting;
- pagination;
- edit;
- hapus;
- lihat bukti dukung;
- download Word.

#### Ketentuan Penting
- Tidak menggunakan workflow status.
- Tidak ada submit, approve, final, atau revisi status.
- Setelah data disimpan, data langsung tersedia di tabel.
- Satu lembar kerja dapat memiliki banyak baris aktivitas.
- Satu aktivitas dapat memiliki banyak PIC.
- Satu aktivitas dapat memiliki banyak bukti dukung.

#### Export Word
Sistem dapat menghasilkan Word yang berisi seluruh isian Ketua Tim pada tahun dan triwulan tertentu.

Untuk bukti dukung:
- gambar dapat ditanam ke Word;
- file PDF/Word/Excel dicantumkan sebagai daftar lampiran;
- sistem juga menyediakan paket ZIP berisi Word + seluruh bukti dukung.

#### Ketentuan hasil rapat Kinerja (Desember 2026)
- Struktur pengisian mengikuti hierarki **Sasaran Strategis → IKU → Rincian Output (RO)**.
- Satu IKU dapat memiliki satu atau beberapa RO; satu RO dapat memiliki beberapa baris kegiatan.
- Setiap RO memiliki daftar baris terpisah untuk kegiatan, kendala, solusi, tindak lanjut, dan rencana tindak lanjut triwulan sebelumnya.
- Setiap baris mendukung tambah, edit, lihat, hapus, pengurutan, dan unggah bukti gambar.
- Rencana tindak lanjut triwulan sebelumnya diisi manual pada pengisian Triwulan IV saat ini. Penyalinan otomatis dari triwulan sebelumnya belum diterapkan.
- Setiap RO memiliki tepat satu PIC yang dipilih dari data pegawai dan satu tanggal batas waktu rencana tindak lanjut.
- Ekspor dilakukan per **RO dan jenis isian**. Beberapa baris kegiatan dalam satu RO menjadi satu file Word; aturan yang sama berlaku untuk kendala, solusi, tindak lanjut, dan rencana tindak lanjut triwulan sebelumnya.
- Paket ZIP, bila digunakan, hanya berisi Word dan bukti dukung untuk RO serta jenis isian yang sedang diekspor.
- Ketentuan baru ini memperbarui aturan ekspor umum dan aturan PIC pada bagian sebelumnya untuk alur Kinerja berbasis RO.

##### Pengelolaan Periode dan Impor Data Kinerja (Desember 2026)
- Halaman admin **Kinerja → Periode Kinerja** dipakai untuk menentukan tahun, triwulan, Ketua Tim, dan tim. Ketua Tim diisi manual oleh pengguna; impor hanya memakai akun admin sebagai placeholder.
- Impor data Excel dijalankan dengan `php artisan kinerja:import-ro {file} --year=2026 --quarters=3,4 --team-leader=1`. Opsi `--dry-run` menampilkan ringkasan tanpa menyimpan; `--force` mengganti isian RO yang sudah ada.
- Impor membaca master Sasaran Strategis/IKU/RO dari lembar TW III serta isian TW III dan TW IV yang sudah tersedia. Isian sejenis dari satu RO digabung menjadi satu baris per jenis agar mudah diedit.
- Baris kode RO tanpa penanda `RO`/`Rincian Output` (mis. `2903 BMA 005. Dokumen ...`) tetap dibaca sebagai header RO, bukan isi lanjutan.
- Kode RO yang berbeda tetapi bernama sama pada IKU yang sama digabung menjadi satu RO (mis. `2909` dan `8130 BMA 005`) agar tidak tercatat ganda antar triwulan.
- Baris kode kegiatan non-RO (mis. `2902.FAN.ZZ1`) tidak disimpan sebagai isian.
- Bila sebuah sel tidak memuat header RO tetapi baris yang sama memuat header, isian mengikuti header pada baris tersebut.
- Impor ulang tidak membuat periode baru bila tahun dan triwulan sudah ada; Ketua Tim yang sudah diatur melalui halaman admin dipertahankan.
- PIC pada RO dapat membuka dan mengisi RO yang ditugaskan kepadanya meskipun periode tersebut milik Ketua Tim lain.
- Halaman portal Kinerja memakai satu alur utama berbasis RO; alur lama Tambah Kinerja dan tabel legacy tetap dipertahankan di backend tetapi tidak ditampilkan pada halaman ini.
- Filter portal ditampilkan berurutan: Tahun, Triwulan, Sasaran Strategis, IKU, lalu Ketua Tim untuk pengguna lintas tim. IKU hanya aktif setelah Sasaran Strategis dipilih; daftar RO hanya ditampilkan setelah IKU dipilih.
- Pencarian aktivitas dihapus karena penyaringan Sasaran Strategis dan IKU menjadi alur utama.
- Tombol Tambah RO hanya ditampilkan pada konteks Sasaran Strategis dan IKU yang sudah dipilih untuk pengguna pengelola master.
- Ekspor portal hanya menyediakan Word per RO dan jenis isian pada box jenis isian masing-masing. ZIP tidak ditampilkan pada portal.
- Kode Sasaran Strategis ditampilkan tanpa awalan `SS` dan mengikuti kode angka dari Excel.
- Word per RO/jenis memakai susunan naskah dinas sederhana: identitas, uraian bernomor, bukti gambar tepat setelah uraian pemiliknya, referensi berkas non-gambar, dan blok tanda tangan Ketua Tim.

### Catatan implementasi 12 Desember 2026
- Implementasi UI, format kode Sasaran Strategis, dan ekspor Word telah dipisahkan dalam commit fitur/perbaikan tersendiri pada branch `feat/kinerja-ui-ekspor`.
- Data lama `performance_entries` dan action ekspor legacy tidak dihapus; kompatibilitas backend tetap dipertahankan sesuai batasan perubahan.
- Dideploy ke produksi pada 12 Desember 2026 dan diverifikasi: halaman login 200, `/kinerja` 302 ke login untuk tamu, data produksi utuh (14 Sasaran Strategis, 17 IKU, 157 isian, 58 RO periode).
- Perbaikan ukuran 12 Desember 2026: lebar bukti gambar dibatasi 300 pt (maksimum selebar area teks) dan tinggi dihitung dari rasio asli gambar, sehingga gambar tidak lagi memenuhi halaman atau gepeng.
- Aturan Arsip 12 Desember 2026: file transaksi dari Keuangan/Realisasi Anggaran dan Kinerja/Sasaran & Realisasi tidak tampil di Semua Berkas; file dari Folder Dokumen Keuangan dan Kinerja tetap tampil melalui relasi dokumen folder.
- Rekap Kinerja 12 Desember 2026: halaman Kinerja menampilkan bagian **Rekap Isian Terisi** di bawah daftar RO — satu baris per RO yang sudah punya isian, memuat jumlah tiap jenis isian (termasuk angka 0), dikelompokkan per IKU, serta tombol Buka RO yang menyetel filter Sasaran/IKU dan menggulir ke kartu RO. Rekap mengikuti filter Tahun, Triwulan, dan Ketua Tim; filter Sasaran/IKU hanya mempersempit.
- Perbaikan 12 Desember 2026: bukti gambar disematkan langsung sebagai binary ke DOCX (sebelumnya file sementara dihapus sebelum writer berjalan sehingga Word menampilkan "linked image cannot be displayed"); blok identitas kinerja memakai tabel dua kolom tanpa garis agar label dan nilai rata.
- Katalog inovasi 12 Desember 2026: menu BAGASTA Generator menampilkan tiga tab tetap — Inovasi Internal, Inovasi Eksternal, dan Inovasi Pusat. Kartu inovasi disimpan di tabel `innovations`, memuat judul, deskripsi, URL tujuan, ikon, warna aksen, urutan, dan status aktif; kartu dibuka di tab baru. Kartu Generator Lembur tetap tersedia di tab Internal dan menuju form lembur lama. Pengelolaan kartu memakai permission `generator.manage`; pengguna lain hanya melihat kartu aktif dengan permission `generator.use`.
- Ilustrasi katalog 12 Desember 2026: kartu Generator Lembur memakai ilustrasi SVG lokal `public/images/generator/generator-lembur.svg` (dokumen, kalender, dan jam lembur) sebagai kepala kartu, dan label tombolnya menjadi **Buka** (sebelumnya "Buka Form").
- Ikon aplikasi 13 Desember 2026: logo BAGASTA dari `Icon_bagasta.png` diolah menjadi aset web — `public/images/brand/bagasta-icon.png` (512 px, latar transparan), `public/apple-touch-icon.png` (180 px), dan `public/favicon.ico` (32 px). Favicon/`apple-touch-icon` dipasang di layout portal dan halaman login; logo teks "B" di sidebar, header mobile, dan login diganti gambar logo.
- Penyelarasan kartu inovasi 13 Desember 2026: kartu dinamis memakai kepala visual rasio 16:9, ikon aksen berukuran besar, judul/deskripsi terbatas, tombol aksi dipasang di bagian bawah, dan kontrol pengelola dipindahkan ke toolbar overlay agar tinggi kartu konsisten dengan Generator Lembur.
- Perbaikan tampilan kartu inovasi 14 Desember 2026: toolbar pengelola dipindah dari kepala visual ke area metadata di bawah deskripsi agar tidak bertabrakan dengan ikon; badge **Nonaktif** hanya ditampilkan sekali di samping judul; aset `public/build` ikut dideploy karena kelas visual baru harus tersedia di produksi.
- Penyeragaman label 14 Desember 2026: tombol kartu inovasi dinamis memakai label **Buka**, sama seperti kartu Generator Lembur.

---

### 5.5 BMN

Fitur:
- master aset;
- kode barang;
- NUP;
- merk/tipe;
- tahun;
- nilai;
- lokasi;
- penanggung jawab;
- kondisi;
- foto;
- riwayat mutasi;
- peminjaman;
- pemeliharaan;
- QR Code aset.

---

### 5.6 Perlengkapan & Rumah Tangga

Fitur:
- persediaan/ATK;
- stok masuk/keluar;
- stok minimum;
- permintaan barang;
- kendaraan;
- ruangan;
- fasilitas kantor;
- pemeliharaan;
- perbaikan.

---

### 5.7 Perencanaan & Hukum

Fitur:
- rencana kerja;
- program/kegiatan;
- SOP;
- SK;
- surat edaran;
- perjanjian;
- MoU;
- dokumen hukum;
- versioning dokumen;
- penandaan dokumen aktif/tidak aktif.

---

### 5.8 Persuratan

Fitur:
- surat masuk;
- surat keluar;
- disposisi;
- tracking tindak lanjut;
- nomor surat;
- upload lampiran;
- pencarian;
- relasi ke arsip.

---

### 5.9 Arsip

Fitur:
- arsip digital terpusat;
- klasifikasi arsip;
- metadata dokumen;
- pencarian full-text;
- tag;
- relasi ke kegiatan/pegawai/modul;
- versioning;
- kontrol akses dokumen.

---

### 5.10 Dokumentasi Kegiatan

Berbasis kegiatan, bukan sekadar galeri.

Fitur:
- profil kegiatan;
- tanggal/lokasi;
- penanggung jawab;
- deskripsi;
- foto;
- video/link;
- dokumen kegiatan;
- album;
- caption/berita internal;
- relasi ke surat tugas, laporan, daftar hadir, dan arsip.

---

### 5.11 BAGASTA Generator

Generator dokumen berbasis template.

Prioritas:
- Laporan Lembur
- Surat Perintah Lembur
- Daftar Hadir Lembur
- Surat Tugas
- Laporan Perjalanan Dinas
- Memo
- Berita Acara
- Notulen
- Surat Pernyataan
- Form Peminjaman BMN
- Laporan Kegiatan

Output:
- DOCX
- PDF bila diperlukan

---

### 5.12 Pusat Dokumen

Repository resmi untuk:
- template Word;
- template Excel;
- template PowerPoint;
- logo;
- kop surat;
- formulir;
- SOP;
- panduan;
- SK;
- materi.

Setiap dokumen memiliki versi, tanggal update, uploader, dan status aktif.

---

### 5.13 Agenda

Kalender kantor untuk:
- rapat;
- pelatihan;
- pendataan;
- perjalanan dinas;
- deadline;
- kegiatan pimpinan;
- kegiatan internal lainnya.

---

### 5.14 Pengumuman

Fitur:
- judul;
- isi;
- prioritas;
- target pengguna/tim;
- tanggal tayang;
- lampiran.

---

### 5.15 Helpdesk

Kategori awal:
- IT;
- jaringan;
- komputer;
- printer;
- BMN;
- ATK;
- kendaraan;
- ruangan;
- kepegawaian;
- keuangan;
- lainnya.

---

### 5.16 Global Search

Satu pencarian untuk menemukan:
- pegawai;
- kegiatan;
- dokumen;
- surat;
- arsip;
- BMN;
- data kinerja;
- helpdesk.

---

### 5.17 Audit Log

Catat aktivitas penting:
- login;
- create;
- update;
- delete;
- download;
- upload;
- perubahan data anggaran;
- perubahan master kinerja;
- perubahan hak akses.

---

### 5.18 Monitoring Kepatuhan (Aditif — Desember 2026)

- Monitoring kepatuhan pengumpulan dokumen dan jam pelatihan (JP) per pegawai, dapat dikonfigurasi sebagai beberapa item.
- Dua jenis item: berbasis dokumen (status otomatis dari dokumen folder yang ditandai pegawai + periode, dapat dikoreksi manual) dan berbasis angka (akumulasi JP terhadap target, usulan pegawai diverifikasi pengelola).
- Kartu ringkasan tampil di Dashboard; halaman detail `/monitoring` menyediakan filter periode/tim, koreksi, verifikasi, dan pengelolaan item tanpa menambah item sidebar.
- Izin baru `monitoring.view` dan `monitoring.manage`; pegawai biasa hanya melihat status pribadi dan dapat mengajukan JP.

---

## 6. Master Data

- Pegawai
- Unit/Tim
- Jabatan
- Pangkat
- Golongan
- Tahun
- Kegiatan
- Sasaran Strategis
- IKU
- Program Anggaran
- Kegiatan Anggaran
- Akun Anggaran
- BMN
- Persediaan
- Ruangan
- Kendaraan
- Jenis Dokumen
- Klasifikasi Arsip
- Jenis Surat

---

## 7. Non-Functional Requirements

### Performance
- Halaman dashboard utama: target < 2 detik pada jaringan lokal normal.
- Tabel besar menggunakan pagination server-side.

### Security
- password hash modern;
- CSRF protection;
- authorization per permission;
- upload file tervalidasi;
- audit log;
- rate limiting login;
- session timeout dapat dikonfigurasi.

### Backup
- backup database harian;
- backup file berkala;
- prosedur restore terdokumentasi.

### Browser
Target utama:
- Chrome/Edge desktop modern;
- Chrome Android.

---

## 8. Definition of Done BAGASTA 1.0

BAGASTA 1.0 dianggap siap ketika seluruh modul blueprint tersedia, role dan permission berfungsi, dashboard transparansi anggaran dapat digunakan, lembar kerja triwulanan dapat diisi dan diekspor ke Word, arsip/dokumen terkelola, dan generator laporan lembur telah berjalan end-to-end.

---

## 9. Milestone Aksi Perubahan (Aditif — November 2026)

Bagian ini ditambahkan berdasarkan dokumen **Milestone Bagasta** dari Kasubag dan menjadi acuan prioritas resmi pengembangan. Ketentuan pada bagian sebelumnya tetap berlaku; bagian ini mengatur urutan dan tenggat pelaksanaan.

### 9.1 Jangka Pendek (9 November 2026 – 9 Januari 2027)

Fokus: penuntasan fondasi sistem dan **7 modul layanan utama**.

1. Dashboard Eksekutif
2. Kepegawaian
3. Keuangan (Transparansi Anggaran)
4. Perencanaan dan Hukum
5. Arsip Digital
6. BAGASTA Generator
7. Pusat Dokumen

Kriteria keberhasilan:

- ketujuh modul tersedia dan dapat diakses sesuai hak akses;
- setiap modul memiliki konten informasi dan dokumen awal;
- fitur utama berfungsi sesuai spesifikasi, termasuk unggah dokumen pada Arsip Digital serta template dan pembuatan dokumen otomatis pada BAGASTA Generator;
- tersedia dokumentasi tangkapan layar setiap modul dan panduan penggunaan BAGASTA 1.0;
- terlaksana uji coba internal, sosialisasi, dan perbaikan bug.

| Tahap | Tanggal | Output |
|---|---|---|
| Tim efektif aksi perubahan | 9–13 Nov 2026 | SK tim, notulen rapat |
| Rencana kerja & anggaran | 16–17 Nov 2026 | Rencana kerja tim |
| Identifikasi kebutuhan sistem & basis data | 18–20 Nov 2026 | Dokumen analisis 7 modul |
| SOP & pangkalan data | 23–27 Nov 2026 | Master berkas, draft SOP |
| Pembangunan portal 1.0 | 30 Nov – 15 Des 2026 | Portal 7 modul + konten + panduan teknis |
| Uji coba internal & sosialisasi | 16–17 Des 2026 | Laporan uji coba, dokumentasi |
| Uji operasional & perbaikan bug | 18–25 Des 2026 | Sistem stabil |
| Monitoring & laporan akhir | 28 Des 2026 – 9 Jan 2027 | Laporan Aksi Perubahan |

**Tenggat fungsional pengembangan: 13 Desember 2026.**

### 9.2 Jangka Menengah (Januari – Juni 2027)

- Integrasi penuh 10 modul pendukung: Kinerja Pegawai, BMN, Perlengkapan & Rumah Tangga, Persuratan, Dokumentasi Kegiatan, Agenda Kantor, Pengumuman, Helpdesk Internal, Global Search, Audit Log.
- Digitalisasi pengisian Lembar Kerja Kinerja Triwulanan tahun 2027 oleh seluruh Ketua Tim (April 2027).
- Survei indeks kepuasan pegawai semester pertama tahun 2027 (Mei–Juni 2027).

### 9.3 Jangka Panjang (Juli 2027 – Desember 2028)

- Audit internal berkala kepatuhan kearsipan digital.
- Diseminasi dan replikasi modul ke BPS Kabupaten/Kota lain di Sumatera Utara.

### 9.4 Dampak pada Prioritas Implementasi

- Pekerjaan redesign tampilan menyeluruh ditunda sampai BAGASTA 1.0 dinyatakan selesai; redesign hanya diterapkan pada halaman yang dibangun ulang dalam 7 modul prioritas.
- Modul di luar 7 prioritas tetap dipertahankan, tetapi penyempurnaannya masuk jangka menengah.
- Ketersediaan data anggaran, dokumen kepegawaian, arsip, dan template dokumen menjadi prasyarat konten awal dan harus disediakan oleh unit terkait.

### 9.5 Integrasi Data SIMPEG melalui Kapow (November 2026)

- Data SIMPEG untuk melengkapi Kepegawaian BAGASTA dikirim Kapow ke API BAGASTA melalui HTTPS; admin tidak perlu mengunggah file secara rutin.
- BAGASTA memvalidasi data per pegawai dan mencocokkan berdasarkan NIP. Data valid dapat langsung memperbarui data pegawai.
- Baris yang gagal validasi tidak diterapkan dan harus tersedia untuk pemeriksaan Admin Kepegawaian, beserta alasan kegagalannya.
- Proses impor mencatat waktu dan ringkasan hasil. Pengiriman ulang batch harus aman dari duplikasi.
- Pegawai yang tidak muncul dalam satu batch tidak otomatis dihapus atau dinonaktifkan.
- Kapow tidak mendapat akses langsung ke database BAGASTA. Kredensial integrasi disimpan di konfigurasi rahasia/environment, bukan kode.
- Daftar field yang boleh diambil, pemetaan field ke data BAGASTA, jadwal kirim, dan format payload harus diverifikasi sebelum implementasi berdasarkan kemampuan Kapow dan data SIMPEG yang diizinkan.
- Data yang tersedia digunakan untuk melengkapi pemantauan jadwal kenaikan pangkat, KGB, pensiun, dan masa berlaku dokumen sesuai field SIMPEG yang disetujui.

### 9.6 Perubahan Pendekatan Pengambilan Data SIMPEG (Aditif — November 2026)

- Pendekatan ekstraksi yang dipilih adalah otomasi browser menggunakan Playwright, bukan Kapow, karena dokumentasi dan ketersediaan Kapow belum dipastikan.
- Scraper dijalankan sebagai proses terpisah dari Laravel dan hanya mengirim field yang disetujui ke API BAGASTA melalui HTTPS; scraper tidak menulis langsung ke database.
- Kredensial login SIMPEG dan token API BAGASTA disediakan melalui environment/secret store pada mesin yang menjalankan scraper. Kredensial, cookie, dan state autentikasi dilarang dikirim melalui chat, ditulis ke kode, atau dikomit.
- URL SIMPEG, alur login, field yang diizinkan, dan contoh struktur data harus diverifikasi sebelum selector serta pemetaan scraper ditetapkan.
- Keputusan 9.5 tentang endpoint penerima, validasi per NIP, pembaruan otomatis data valid, pemeriksaan admin untuk data bermasalah, idempotensi, dan larangan penghapusan otomatis tetap berlaku; penyebutan Kapow pada 9.5 digantikan oleh pendekatan Playwright pada bagian ini.
- Allowlist awal yang disetujui: NIP, nama, status kepegawaian, unit/tim, jabatan, pangkat/golongan, TMT pangkat, tanggal KGB berikutnya, dan perkiraan pensiun. NIK, alamat, rekening, dan field sensitif lain yang tidak diperlukan tidak diambil.

### 9.7 Penyegaran Tampilan Bento Soft-Tinted & Color-Coded Khas BPS (Aditif — November 2026)

- Identitas visual BAGASTA mengadopsi tiga warna khas BPS (**Biru `#0066B2`/`#0284C7`**, **Hijau `#059669`/`#10B981`**, dan **Oranye `#EA580C`/`#F97316`**) dengan pendekatan **Bento Soft-Tinted & Color-Coded Modules**.
- Pembagian warna fungsional:
  - **Biru BPS**: Identitas utama portal, sapaan hero, navigasi utama, Kepegawaian, Arsip Digital, dan Persuratan.
  - **Hijau BPS**: Transparansi Anggaran/Keuangan (Pagu & Realisasi), Kinerja Pegawai, Perencanaan & Hukum, serta indikator capaian.
  - **Oranye BPS**: BAGASTA Generator, Pusat Dokumen, Agenda, Pengumuman, BMN/Perlengkapan, dan sorotan aksi.
- Elemen visual mencakup *tri-color top ribbon* (`bps-tricolor-bar`), *frosted glass sticky header*, *tinted icon badges* pada sidebar dan kartu Bento KPI/Akses Cepat, tanpa menambah dependency CSS/JS baru.

### 9.8 Pengelompokan Folder Dokumen Layanan di Dalam Modul (Aditif — November 2026)

- Setiap menu layanan yang aktif (`Kepegawaian`, `Keuangan`, `Kinerja Pegawai`, `BMN`, `Perlengkapan & Rumah Tangga`, `Perencanaan & Hukum`, `Persuratan`, `Arsip`, dan `Pengumuman`) memiliki tab **Folder Dokumen** langsung di dalam halamannya tanpa menambah item baru di sidebar.
- Lima kategori di luar menu aktif (`PPID`, `PBJ`, `SAKTI`, `Rumah Dinas`, dan `SK`) diabaikan sesuai keputusan ruang lingkup.
- Tampilan dan grafik eksisting pada halaman modul (khususnya grafik statistik pada menu Kepegawaian) dipertahankan utuh pada tab data utama.
- Pengelola modul sesuai hak akses masing-masing (`*.manage` per modul, seperti `Admin BMN`, `Admin Keuangan`, `Admin Kepegawaian`, `Ketua Tim`, dll.) dapat menambah, mengubah, dan menghapus folder/sub-folder serta mengunggah berkas dokumen (terintegrasi ke tabel `files` pada storage lokal terproteksi) maupun menautkan URL eksternal.
- Pengguna dengan izin lihat pada modul terkait (`*.view`) dapat menelusuri isi folder dan mengunduh berkas atau membuka tautan dokumen.

### 9.9 Impor Berkas Ekspor Resmi SIMPEG di Menu Kepegawaian (Aditif — November 2026)

- Karena halaman SSO/SIMPEG BPS dilindungi anti-bot Cloudflare yang memblokir otomasi browser langsung, jalur pembaruan rutin oleh Admin Kabupaten (`pegawai.manage`) dilengkapi dengan tombol **Impor SIMPEG (.xls)** pada menu Kepegawaian menggunakan berkas ekspor resmi `Daftar Pegawai_*.xls` (BIFF8) maupun `.xlsx`.
- Pemrosesan berkas dilakukan secara native di PHP tanpa dependency eksternal baru, memvalidasi header wajib ekspor SIMPEG sebelum menyentuh data, mencocokkan pegawai berdasarkan NIP 18 digit, tidak menghapus/menonaktifkan pegawai yang tidak muncul di berkas, memetakan Pangkat ASN dari Golongan, serta menghitung otomatis Perkiraan Pensiun (BUP 58 tahun) dan KGB Berikutnya (siklus 2 tahun) bila belum terisi.
- Endpoint API `POST /api/integrations/simpeg/imports` dan panel **Riwayat Sinkronisasi SIMPEG** tetap dipertahankan untuk mencatat setiap proses impor beserta daftar kendala baris bagi admin.

### 9.10 Grafik Analisis SDM pada Menu Kepegawaian (Aditif — November 2026)

- Menu Kepegawaian menyediakan grafik **Komposisi Golongan**, **Proyeksi Pensiun per rentang 5 tahun**, **Kelompok Usia**, dan **Masa Kerja** dari agregat pegawai aktif.
- Keempat grafik berada dalam satu panel tab dengan tinggi tampilan tetap; hanya satu grafik ditampilkan pada satu waktu untuk menjaga halaman tetap ringkas.
- Data tanggal lahir atau TMT CPNS yang kosong tidak dihitung pada agregat terkait; tahun pensiun kosong atau lampau tidak ditampilkan. Pegawai tanpa golongan tetap dihitung dalam kategori `Belum diisi`.
- Grafik pendidikan, gender, dan status kepegawaian yang telah ada tetap dipertahankan.

### 9.11 Pusat Berkas: Pratinjau, Tautan, dan Arsip Terpadu (Aditif - Desember 2026)

- Setiap berkas unggahan kini memiliki metadata asal (`source_module`, `source_label`) dan visibilitas (`internal`/`restricted`) pada tabel `files`, diisi otomatis oleh satu action `StoreFile` di seluruh titik unggah.
- Tombol **pratinjau (ikon mata)** menampilkan PDF dan gambar langsung di modal aplikasi melalui endpoint `files/{file}/preview`; jenis Word/Excel/ZIP hanya menampilkan keterangan dan tombol unduh karena tidak dapat dirender browser.
- (Revisi Desember 2026) **Ikon mata selalu ditampilkan pada setiap berkas**; untuk Word/Excel/ZIP modal menampilkan keterangan "tidak dapat dipratinjau" beserta tombol unduh. Deteksi pratinjau memakai MIME dan, bila MIME generik (`application/octet-stream`), memakai ekstensi/nama berkas sebagai cadangan sehingga PDF/gambar lama tetap bisa dipratinjau.
- Formulir unggah menyediakan isian opsional **Tautan Dokumen** dan setiap berkas memiliki tombol **Salin tautan** yang menyalin tautan internal (wajib login).
- Menu Arsip memiliki tab **Semua Berkas** yang menggabungkan berkas dari seluruh menu, dilengkapi filter nama, asal menu, rentang tanggal diubah, urutan, dan jumlah baris per halaman.
- Berkas asal **Kepegawaian** dikecualikan dari daftar gabungan dan hanya dapat diakses Super Admin atau pemegang izin `pegawai.manage`; aturan yang sama berlaku pada pratinjau dan unduh langsung.
- Berkas lama dilengkapi metadata sekali lewat perintah `php artisan files:backfill-source` (idempoten).

### 9.12 Impor FA Asli dan Grafik Realisasi (Aditif — Desember 2026)

- Admin Keuangan dapat mengunggah berkas FA asli `.xlsx`; sistem mengekstrak baris ringkasan berkode `GG` serta pengecualian `FAN.ZZ1`, `EBD.955`, dan `WA.2886`, dan melewati baris catatan `*Lock Pagu`.
- Total KPI diambil dari baris `JUMLAH SELURUHNYA` pada berkas (bukan penjumlahan baris ringkasan karena baris induk dan turunan bertumpang tindih), dengan dukungan pergeseran kolom realisasi/sisa pada berkas asli.
- Hasil ekstraksi ditampilkan sebagai pratinjau yang dapat diperiksa, diedit, ditambah barisnya, dinonaktifkan per baris, disimpan sebagai draf, lalu diterbitkan oleh operator.
- Setiap periode menyimpan snapshot sendiri; hanya satu snapshot `published` per tahun, dan snapshot lama tetap tersedia sebagai riwayat yang dapat diduplikasi atau diaktifkan kembali.
- Berkas FA asli disimpan sebagai dokumen sumber pada tabel `files` dengan modul asal `keuangan`.
- Grafik menampilkan **Pagu Revisi** dibanding **Realisasi s.d. Periode** per kegiatan, dengan tooltip persentase dan sisa anggaran.
- Alert realisasi: `< 50%` bertanda merah "Realisasi rendah"; `50%–< 75%` bertanda oranye "Perlu perhatian"; banner di atas grafik menghitung jumlah kegiatan di bawah 50%.
- Di bawah grafik/riwayat ditampilkan catatan persis: `untuk melihat detailnya silahkan buka FA detail terbaru`.
- Dashboard eksekutif dan menu Keuangan memakai snapshot FA aktif sebagai sumber Pagu Setelah Revisi dan Realisasi; Pagu Awal tetap berasal dari data anggaran tahunan.

### 9.13 Edit Metadata Dokumen pada Menu Asal (Aditif — Desember 2026)

- Pengguna yang memiliki izin kelola pada menu asal dapat memperbaiki metadata dokumen yang telah diunggah — misalnya nomor, tanggal, judul, jenis, masa berlaku, catatan, atau tautan — tanpa mengganti berkas fisiknya.
- Menu Arsip > **Semua Berkas** hanya menyediakan aksi lihat/pratinjau, unduh, dan salin tautan; tidak ada tombol Edit di sana. Pengeditan tetap dilakukan pada menu asal dokumen.
- Cakupan menu asal: Arsip, Pusat Dokumen, Persuratan, Kepegawaian, Perencanaan & Hukum, dan Folder Dokumen.
- Keputusan terbaru (Desember 2026): dokumen revisi Keuangan **tidak** disertakan karena panel revisi sengaja tidak lagi ditampilkan pada dashboard Keuangan (hanya Impor FA).
- Impor FA dan lampiran bukti kinerja tidak memakai editor metadata generik karena berkas tersebut merupakan bagian dari proses impor/entri induknya.
- Edit metadata tidak mengubah `file_id`, path, checksum, maupun isi berkas lama; penggantian berkas fisik hanya terjadi bila pengguna secara eksplisit mengunggah berkas baru pada menu asal.

### 9.14 UX Folder Dokumen Berbasis Faceted Navigation (Aditif — Desember 2026)

- Tab **Folder Dokumen** di seluruh modul aktif kini default menampilkan seluruh dokumen modul (dokumen-first) tanpa harus masuk-keluar folder, dengan pencarian lintas folder dan panel facet: **Kategori Folder** (pohon folder beserta jumlah dokumen subtree, termasuk grup terlipat "Folder tanpa dokumen"), **Tahun Periode**, **Pegawai** (bila ada dokumen bertag monitoring), **Tipe Berkas**, dan **Pengunggah**.
- Filter facet tunggal per kelompok, dapat digabung (AND), ditampilkan sebagai chip aktif yang dapat dilepas satu per satu; tombol **Hapus semua** mereset seluruh filter dan pencarian. Daftar diurutkan Terbaru/Terlama/Judul A–Z dan dipaginasi 20 baris per halaman.
- Setiap baris dokumen menampilkan judul, deskripsi, berkas asli, lokasi folder lengkap yang dapat diklik untuk memfilter folder, badge pegawai + periode monitoring, tanggal dan pengunggah, serta aksi pratinjau/unduh/salin tautan/edit/hapus sesuai izin.
- Struktur folder tetap utuh; pengguna dengan izin kelola modul dapat membuka mode **Kelola Folder** terpisah untuk membuat subfolder, mengubah/menghapus folder, dan mengunggah dari folder tertentu, lalu kembali ke daftar dokumen dengan filter folder tetap terbawa.
- Form upload/edit dokumen lama dipertahankan, termasuk kewajiban tag pegawai/tahun/bulan pada folder yang terhubung ke monitoring kepatuhan; bila tidak ada filter folder aktif, folder tujuan harus dipilih eksplisit.
- Tidak ada perubahan skema database maupun library baru; menu Arsip (Semua Berkas) tidak berubah.

### 9.15 UX Folder Dokumen: Pohon Collapsible, Breadcrumb Lokasi, dan Menu Aksi (Aditif — Desember 2026)

- Sidebar **Kategori Folder** kini berupa pohon collapsible yang hanya merender node yang sedang terlihat. Default hanya folder level pertama; folder berisi menampilkan chevron untuk membuka/menutup anak folder dengan animasi halus dan indikator `aria-expanded` yang ikut berubah.
- State buka/tutup folder disimpan di `localStorage` per modul (`bagasta:folder-tree:<module_key>:expanded`) dan disinkronkan ke server, sehingga tetap terjaga saat halaman dimuat ulang. Bila pengguna memfilter sebuah folder dari breadcrumb, folder induknya otomatis dibuka agar posisi folder terlihat di pohon.
- Jumlah dokumen pada setiap baris folder tetap ditampilkan, termasuk folder kosong yang kini ikut terlihat di pohon (tidak lagi dipisah ke grup terlipat). ID folder di luar modul aktif diabaikan saat sinkronisasi state.
- Kolom **Lokasi Folder** pada tabel dokumen kini berupa breadcrumb: setiap segmen nama folder dapat diklik untuk memfilter folder tersebut, memiliki tooltip path lengkap, dipotong dengan elipsis, dan tetap rapi pada layar sempit.
- Aksi baris dokumen diringkas: aksi utama (Pratinjau untuk berkas yang dapat dipratinjau, Unduh untuk berkas lain, atau Buka Tautan untuk dokumen tautan saja) tetap terlihat, sedangkan Unduh, Salin Link, Buka Tautan, **Rename**, **Edit Metadata**, dan **Hapus** ditempatkan pada menu dropdown ⋮ dengan navigasi keyboard (Enter/Space, panah atas/bawah, Escape) dan penutupan saat klik di luar.
- **Rename** membuka modal ringkas untuk mengubah `title` dokumen saja; nama berkas fisik, tautan, tag monitoring, dan relasi folder tidak berubah. Item Edit Metadata dan Hapus tetap hanya tampil untuk pengguna dengan izin kelola modul, dan otorisasi server tetap diperiksa pada setiap aksi.
- Tidak ada perubahan skema database, route, maupun library baru; perilaku upload/edit/hapus, pagination, mode **Kelola Folder**, dan menu Arsip tetap seperti pada 9.14.

### 9.16 Isi Folder pada Mode Kelola Folder (Aditif — Desember 2026)

- Sejak refactor faceted navigation pada 9.14, mode **Kelola Folder** hanya merender kartu subfolder. Akibatnya dokumen yang berada langsung di folder aktif tidak tampil, sehingga folder yang berisi dokumen (mis. folder pegawai **Muslikhatun** dengan 3 dokumen pada modul Kepegawaian) tampak kosong saat dibuka, meskipun kartu foldernya menampilkan jumlah dokumen.
- Mode kelola kini menampilkan bagian **Dokumen di Folder Ini** berisi dokumen yang berada langsung di folder aktif, lengkap dengan judul, keterangan, nama berkas, tag pegawai/periode, waktu unggah, pengunggah, dan menu aksi dokumen yang sama dengan mode dokumen.
- Daftar hanya memuat dokumen langsung pada folder aktif; dokumen di dalam subfolder tetap tampil saat subfolder dibuka agar tidak menduplikasi isi kartu subfolder. Daftar dibatasi 10 dokumen per halaman dengan pagination Livewire dan halaman kembali ke awal saat berpindah folder.
- Kondisi kosong dibedakan: root tanpa folder menampilkan ajakan membuat folder, sedangkan folder tanpa subfolder dan tanpa dokumen menampilkan pesan "Folder ini masih kosong."
- Tidak ada perubahan skema database, route, atau library baru; query tetap dibatasi `module_key` modul aktif sehingga dokumen modul lain tidak ikut tampil.

### 9.17 Deteksi Header FA Detail yang Fleksibel (Aditif — Desember 2026)

- Impor FA asli tidak lagi mensyaratkan judul persis `LAPORAN KETERSEDIAAN DANA DETAIL TA <tahun>`. Judul boleh bervariasi selama diawali `LAPORAN` dan memuat kata kunci `REALISASI`, `KETERSEDIAAN DANA`, atau `FA` — misalnya `LAPORAN REALISASI SP2D TA 2026` pada berkas `Laporan Fa Detail (16 Segmen) (51).xlsx`.
- Tahun anggaran diambil dari `TA <tahun>` pada judul; bila judul tidak memuat tahun, tahun diambil dari baris `Periode <Bulan> <tahun>`. Jika keduanya ada tetapi berbeda, berkas ditolak.
- Penanda struktur FA tetap wajib: baris periode dengan bulan dikenal, kolom `Pagu Revisi` dan `SISA ANGGARAN`, baris `JUMLAH SELURUHNYA`, serta keberadaan baris ringkasan berkode `GG`. Berkas yang bukan laporan FA atau yang kolom wajibnya diubah tetap ditolak.
- Periode, total, aturan baris `GG`, pengecualian `FAN.ZZ1`/`EBD.955`/`WA.2886`, dan validasi tahun yang dipilih pengguna tidak berubah. Tidak ada perubahan skema database, route, atau library baru.

### 9.18 Card Keuangan dari Jumlah Baris FA Detail yang Dicentang Pakai (Aditif — Desember 2026)

- Card **Pagu Setelah Revisi**, **Realisasi**, dan **Sisa Anggaran** (termasuk persentase realisasi serta keterangan lock/periode lalu/periode ini) pada dashboard Keuangan dan dashboard eksekutif kini dihitung dari penjumlahan baris FA detail yang dicentang **Pakai** (`is_included`) pada snapshot published aktif, menggantikan total tersimpan snapshot.
- Baris yang tidak dicentang **Pakai** tidak ikut dijumlahkan. Karena baris induk dan anak bisa sama-sama ada di tabel, pengguna mengatur sendiri baris yang dihitung melalui checkbox `Pakai` (atau menghapus baris) agar tidak terjadi hitung ganda.
- Persentase realisasi card dihitung dari `total_realisasi / total_pagu × 100` (dua desimal). Bila snapshot tidak memiliki baris aktif, card memakai total tersimpan sebagai cadangan agar tidak menampilkan nol.
- Halaman pratinjau FA menampilkan strip **Jumlah baris Pakai** (Pagu, Realisasi, Sisa, Persentase) yang ikut berubah saat checkbox `Pakai` diubah, sehingga mudah dicocokkan dengan card.
- Input **Total** tersimpan pada pratinjau, logika ekstraksi, dan grafik realisasi tidak berubah. Tidak ada perubahan skema database, route, atau library baru.

### 9.19 Snapshot FA Aktif adalah Terbitan Terakhir (Aditif — Desember 2026)

- Tombol dan aksi **Jadikan aktif** pada tabel **Riwayat Impor FA** dihapus. Snapshot aktif adalah snapshot berstatus `PUBLISHED` terbaru untuk tahun anggaran terpilih.
- Menerbitkan snapshot baru otomatis mengarsipkan snapshot aktif sebelumnya dan menjadikan snapshot baru sebagai `PUBLISHED` aktif; tidak ada lagi aktivasi manual dari arsip.
- Snapshot arsip tetap dapat dilihat (**Lihat**) dan diduplikasi (**Duplikat**). Untuk memakai versi lama, duplikat menjadi draf lalu terbitkan, sehingga versi terbit terbaru itulah yang aktif.
- Riwayat, status tersimpan (`draft`, `published`, `archived`), skema database, route, dan library tidak berubah.

### 9.20 Zona Waktu pada Riwayat Impor FA (Aditif — Desember 2026)

- Kolom **Waktu** pada tabel **Riwayat Impor FA** kini ditampilkan dalam WIB (`Asia/Jakarta`). Sebelumnya timestamp dari serialisasi `toArray()` berformat UTC sehingga jam tampil 7 jam lebih awal (mis. 10:24 WIB tampil 03:24).
- Data di database tidak berubah; hanya konversi zona waktu saat menampilkan riwayat. Tidak ada perubahan skema database, route, atau library baru.

### 9.21 Pembaruan Logo dan Favicon BAGASTA (Aditif — Desember 2026)

- Ikon persegi dari `Faveicon_bagastanew.png` diolah menjadi `public/images/brand/bagasta-icon.png` (512 px transparan), `public/apple-touch-icon.png` (180 px, latar putih), dan `public/favicon.ico` multi-ukuran 16/32/48 px. Ikon ini dipakai di sidebar, header mobile, kartu login, dan sebagai favicon.
- Logo horizontal dari `Logo_bagastanew.png` disimpan sebagai `public/images/brand/bagasta-logo.png` (1200×400) dan menggantikan `public/logo_bagasta.png`; logo tampil di panel kiri halaman login dalam kotak putih dengan tagline "Satu Portal, Semua Layanan" di bawahnya.
- Tautan aset brand diberi query `?v=2` agar cache browser lama diperbarui. Tanpa perubahan skema database, route, atau library baru.
- Pembaruan 16 Desember 2026: logo horizontal diganti versi berlatar transparan dari `logobagastanew-bg.png` menjadi `public/images/brand/bagasta-logo.png` dan `public/logo_bagasta.png` (1200×400 RGBA), ditampilkan di kotak putih panel login dengan query `?v=3`. Favicon dan ikon persegi tidak berubah.

### 9.22 JP dari Sertifikat di Folder Kompetensi Pegawai (Aditif — Desember 2026)

- Unggah/edit dokumen di folder yang terhubung ke item monitoring bertipe angka (mis. **JP Tahunan** dengan folder **Kompetensi Pegawai**) kini menampilkan field wajib **Jumlah JP** (0,01–1.000) untuk setiap item numerik aktif yang folder sumbernya mencakup folder tujuan.
- Menyimpan dokumen otomatis membuat/memperbarui `monitoring_entries` terverifikasi (`source = document`) yang tertaut ke dokumen lewat kolom baru `monitoring_entries.module_document_id` (FK cascade ke `module_documents`, unik per dokumen + item), sehingga JP langsung terhitung di monitoring tanpa menunggu verifikasi.
- Mengedit judul/pegawai/periode/Jumlah JP memperbarui entri yang sama; menghapus dokumen/folder atau memindahkan dokumen keluar folder JP otomatis menghapus entri tertaut sehingga total JP tidak menggantung.
- Dokumen lama yang sudah terunggah dapat diisi JP-nya melalui **Edit Metadata** dokumen. Alur usulan JP (`monitoring_submissions`), entri manual, item bertipe dokumen, dan skema `module_documents` tidak berubah.

### 9.23 Tabel Detail Monitoring JP Tanpa Kolom Nilai / Entri (Aditif — Desember 2026)

- Tombol **Lihat semua** pada setiap kartu monitoring di Dashboard tetap menuju halaman detail `/monitoring?item=<slug>` dan item sesuai slug langsung terpilih.
- Untuk item monitoring bertipe angka (mis. **JP Tahunan**), tabel pegawai di halaman detail tidak lagi menampilkan kolom **Nilai / Entri**, daftar entri/sertifikat, maupun teks "Belum ada entri."; tabel menampilkan **Pegawai**, **Tim**, **Status** (badge Sudah/Belum, progres `x / target unit`, keterangan menunggu verifikasi, "Dikoreksi manual"), dan **Aksi** (termasuk **Tambah entri**).
- Kolom **Bukti Dokumen** untuk item bertipe dokumen tetap ditampilkan seperti sebelumnya. Tabel usulan menunggu verifikasi dan logika perhitungan/verifikasi tidak berubah; tidak ada perubahan skema database, route, atau library.

### 9.24 Dashboard Ringkasan Monitoring per Item (Aditif — Desember 2026)

- Halaman `/monitoring?item=<slug>` (tujuan tombol **Lihat semua** pada kartu monitoring) memiliki tab **Ringkasan** (default) dan **Detail Pegawai**.
- Tab **Ringkasan** menampilkan kartu KPI **Sudah Mengumpulkan**, **Belum Mengumpulkan**, **Menunggu Verifikasi** (khusus item angka: jumlah usulan dan total nilai) atau **Target per Pegawai** (item dokumen), serta **Capaian** (total dan rata-rata per pegawai; satuan mengikuti `unit_label` item atau `dokumen`), progress bar capaian keseluruhan, daftar **Pegawai dengan Capaian Terbanyak (Top 5)** dan **Pegawai dengan Capaian Terendah (Bottom 5)** berdasarkan nilai periode terpilih. Ranking memakai seluruh pegawai aktif tanpa filter tim/cari dan berlaku untuk item angka maupun dokumen.
- Tab **Detail Pegawai** memuat filter tahun/bulan/tim/cari, tabel pegawai, tabel usulan menunggu verifikasi, Tambah entri, Koreksi, dan Kelola Item seperti sebelumnya. Tidak ada perubahan skema database, route, atau library baru.

### 9.25 Upload Banyak Berkas ke Satu Folder Dokumen (Aditif — Desember 2026)

- Form **Upload Dokumen** pada mode tambah dapat memilih hingga **20 berkas sekaligus** ke folder tujuan yang sama (maks. 25 MB per berkas, tipe berkas sama seperti sebelumnya).
- Setiap berkas menjadi satu dokumen dengan judul otomatis dari nama berkas tanpa ekstensi (maks. 255 karakter). Judul manual tetap dipakai untuk satu berkas atau dokumen tautan; saat lebih dari satu berkas judul manual diabaikan.
- Metadata bersama (folder tujuan, keterangan, pegawai/tahun/bulan untuk folder termonitor, dan **Jumlah JP**) berlaku untuk semua dokumen yang dibuat. Pada folder JP, setiap dokumen mendapat entri `monitoring_entries` tertaut sendiri dengan nilai JP yang sama sehingga total JP terakumulasi sesuai jumlah berkas.
- Tautan eksternal tidak dapat digabung dengan multi-berkas; mode **Edit Dokumen** tetap mengganti satu berkas seperti sebelumnya. Tidak ada perubahan skema database, route, atau library baru.

### 9.26 Peningkatan Arsitektur dan Keamanan Akses (Aditif — Desember 2026)

- Unduhan bukti dukung kinerja (entry dan rincian output RO) ditangani oleh `FileDownloadController` dengan nama route yang sama seperti sebelumnya; closure di `routes/web.php` diganti method controller tanpa mengubah URL maupun aturan akses.
- Otorisasi sumber daya inti dipusatkan melalui Policy/Gate untuk berkas, folder modul, dokumen modul, bukti dukung kinerja, bukti dukung rincian output, dan akses RO periode kinerja. Aturan izin dan kepemilikan sama seperti sebelumnya; sebagai penguatan keamanan, pengguna tanpa `employee_id` dan RO tanpa PIC kini ditolak secara eksplisit.
- Logic kompleks pada komponen Livewire diekstrak ke Service/Action domain agar dapat diuji terpisah: persuratan (generator nomor dan simpan surat), kepegawaian (statistik pegawai serta simpan/hapus dokumen pegawai), dokumen modul, monitoring (ringkasan dashboard dan simpan item), serta akses modul kinerja.
- Penanganan identitas pengguna legacy (`App\Models\User` dan relasi ke `App\Domain\Employee\Models\Employee`) didokumentasikan secara aditif di `architecture.md`; struktur folder tidak diubah.
- Ditambahkan unit test untuk logic inti keuangan/FA, jenis isian kinerja, kode sasaran strategis, generator dokumen, dan sumber berkas.
- Tidak ada perubahan skema database maupun URL route; alur pengguna normal tidak berubah dan tidak ada library baru yang ditambahkan.

### 9.27 Penyelarasan Batas Unggah Berkas Dokumen Folder (Aditif — Desember 2026)

- Validasi form dan label UI folder dokumen menerima berkas hingga **25 MB per berkas**, tetapi sebelumnya ada dua batas yang lebih rendah: aturan unggah sementara Livewire memakai default 12 MB (12288 KB), dan PHP produksi memakai `upload_max_filesize`/`post_max_size` 10 MB. Akibatnya unggahan berkas di atas 10 MB gagal dengan respons HTTP 413 dari web server sebelum validasi aplikasi berjalan, dan pengguna melihat pesan umum "The fileUploads failed to upload." Data log akses produksi 17 Desember 2026 mencatat kegagalan 413 tersebut pada unggahan folder BMN **Sertifikat Tanah Kantor dan Rumah Dinas** serta beberapa unggahan Kepegawaian.
- `config/livewire.php` kini menyelaraskan aturan unggah sementara Livewire menjadi maksimal **25600 KB (25 MB)** agar sama dengan validasi `ModuleFolderManager`.
- Pesan gagal unggah, ukuran berlebih, dan tipe berkas tidak didukung tersedia dalam Bahasa Indonesia melalui `lang/id/validation.php`; pesan gagal unggah mengingatkan batas 25 MB per berkas dan batas total server. Validasi folder modul menyebut batas **25 MB** dan format yang didukung, sedangkan pesan ukuran global memakai `:max KB` agar tetap akurat untuk modul lain dengan batas berbeda (10/20 MB).
- Prasyarat hosting: `upload_max_filesize` minimal 30 MB dan `post_max_size` minimal 40 MB diatur melalui cPanel MultiPHP INI Editor / berkas INI docroot (lihat `DEPLOYMENT.md`). Bila total beberapa berkas yang dipilih melebihi `post_max_size`, unggahan tetap ditolak dengan pesan yang jelas dan pengguna dapat mengunggah dalam kelompok lebih kecil.
- Di produksi 17 Desember 2026, batas PHP web dinaikkan menjadi `upload_max_filesize=30M` dan `post_max_size=40M` melalui `php_value` di `public/.htaccess` (LiteSpeed SAPI; `.user.ini`/`php.ini` docroot tidak diterapkan oleh LiteSpeed) dan diverifikasi dengan unggahan multipart 15 MiB yang mengembalikan HTTP 200 tanpa 413.
- Tidak ada perubahan skema database, route, maupun library baru; validasi aplikasi tetap menolak berkas >25 MB dan lebih dari 20 berkas per unggahan.

### 9.28 Perbaikan Angka Kartu Arsip Digital di Dashboard Eksekutif (Aditif ? Desember 2026)

- Kartu **Arsip Digital** pada Dashboard Eksekutif sebelumnya menghitung baris tabel `archives` (Arsip Dokumen lama), sedangkan menu Arsip saat ini menampilkan **Semua Berkas** dari seluruh modul melalui tabel `files`. Data produksi 17 Desember 2026 menunjukkan `archives` kosong sementara `files` berisi 398 berkas, sehingga kartu menampilkan **0** padahal menu Arsip berisi banyak berkas.
- Aturan daftar berkas Arsip dipusatkan pada `FileSource::archiveFilesQuery($user)` dan dipakai bersama oleh menu Arsip (Semua Berkas) serta kartu **Arsip Digital**, sehingga angka kartu selalu sama dengan jumlah berkas yang dapat dilihat pengguna pada menu tersebut (termasuk pengecualian berkas transaksi Keuangan/Kinerja dan pembatasan berkas Kepegawaian).
- Tidak ada perubahan skema database, route, maupun library baru; hak akses berkas tetap sama seperti sebelumnya.
