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
