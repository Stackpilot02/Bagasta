# Perbaikan Tampilan Dokumen, Keuangan, dan Arsip — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memperbaiki alur dokumen pegawai, memperjelas kegiatan realisasi rendah di grafik, menyisakan Impor FA di Keuangan, serta menyederhanakan menu Arsip.

**Architecture:** Perubahan terlokalisasi pada Livewire dan Blade yang sudah ada, tanpa migrasi atau dependency. Tiap modul memiliki test regresi sendiri; file/dokumen lama dan backend riwayat tetap dipertahankan.

**Tech Stack:** Laravel, Livewire, Blade, PHPUnit, Tailwind yang sudah ada.

**Spec:** `docs/superpowers/specs/2026-12-10-perbaikan-tampilan-dokumen-keuangan-arsip-design.md`

## Global Constraints

- Tidak menghapus atau memodifikasi file dokumen pegawai yang sudah ada.
- Tidak menghapus data riwayat keuangan maupun backend terkait.
- Tidak menambah dependency atau migrasi database.
- Komentar dan pesan commit menggunakan Bahasa Indonesia.
- Jangan commit file untracked pengguna: `Laporan Fa Detail (edit).xlsx`, `Laporan Fa(asli).xlsx`, `README_sso.md`.

## Review Focus

- Edit metadata tidak sengaja memutus tautan file lama — test memastikan relasi file tetap sama setelah metadata disimpan.
- Edit metadata dengan field opsional kosong tetap valid dan tidak menghapus file — test memakai dokumen tanpa tautan/masa berlaku.
- Grafik dengan 0 kegiatan di bawah 50% tidak menampilkan daftar perhatian kosong/menyesatkan — test kondisi normal/empty jika data dapat dibentuk dengan pola fixture yang ada.
- Tab Arsip khusus tidak boleh mengubah tampilan folder modul lain — test komponen tab secara terarah atau verifikasi menu Arsip dan satu modul lain.
- Data dari impor FA tetap tampil sesudah tiga tab dihilangkan — test memastikan tab Impor FA serta entri unggahan tetap ter-render.

---

### Task 1: Dokumen Pegawai

**Files:**
- Modify: `app/Livewire/Portal/Employee/EmployeeDirectory.php`
- Modify: `resources/views/livewire/portal/employee/employee-directory.blade.php`
- Test: `tests/Feature/EmployeeDirectoryTest.php` (atau file test kepegawaian yang sudah ada; ikuti lokasi test terkait)

**Interfaces:**
- Gunakan properti dokumen/form dan method `openDocuments`, `closeDocuments`, `saveDocument` yang sudah tersedia.
- Tambahkan state edit yang minimal (`editingDocumentId`) dan method edit/save yang sesuai pola komponen.

- [x] Tambahkan test bahwa membuka Dokumen menampilkan daftar/file dokumen lama, form tambah tidak terlihat sampai tombol **Tambah Dokumen** ditekan, dan tombol tersebut membuka form.
- [x] Jalankan test baru dan pastikan gagal pada tampilan sekarang.
- [x] Tambahkan state tampilan form terpisah; ubah `saveDocument` agar mempertahankan perilaku tambah baru.
- [x] Tambahkan aksi edit metadata: isi form dari dokumen terpilih, validasi ulang field yang diedit, dan simpan metadata pada record yang sama. Berkas pengganti opsional; jika tidak diunggah, relasi file dan file storage lama harus tetap sama. Aksi hapus tidak ditampilkan.
- [x] Tambahkan test regresi edit nomor/tanggal dan assert file id/path tidak berubah ketika tidak ada berkas pengganti.
- [x] Jalankan test kepegawaian terkait dan pastikan lulus.

### Task 2: Dashboard Keuangan

**Files:**
- Modify: `resources/views/livewire/portal/finance/finance-dashboard.blade.php`
- Test: `tests/Feature/FaImportTest.php` dan/atau `tests/Feature/FinanceModuleTest.php`

**Interfaces:**
- Data grafik tetap dari `$faChart` dengan arrays `labels`, `uraian`, `persentase`, dan data lainnya.
- Livewire `activeTab` tetap dipakai untuk membuka Impor FA; hilangkan cabang UI tiga tab lama saja.

- [x] Tambahkan test bahwa label tiga tab lama tidak dirender, tab **Impor FA** tetap tersedia, dan daftar impor/Excel masih dirender.
- [x] Tambahkan test bahwa kegiatan di bawah 50% mempunyai indikator visual/perhatian yang eksplisit menggunakan data `$faChart` yang sama.
- [x] Jalankan test baru dan pastikan gagal sebelum perubahan view.
- [x] Hapus markup tiga tab dan konten tampilannya tanpa menghapus method/model/backend; jadikan Impor FA satu-satunya panel di area tersebut.
- [x] Beri penanda merah/oranye pada batang kegiatan dengan persentase < 50% dan tampilkan ringkasan nama/kode kegiatan yang perlu perhatian. Pertahankan warna normal untuk kegiatan lainnya dan jangan mengubah nilai sumber grafik.
- [x] Jalankan test Finance/FA terkait dan pastikan lulus.

### Task 3: Menu Arsip

**Files:**
- Modify: `resources/views/livewire/portal/archive/archive-index.blade.php`
- Modify only if necessary: `resources/views/components/portal/module-tabs.blade.php`
- Test: test feature Arsip yang sudah ada atau `tests/Feature/ArchiveIndexTest.php`

**Interfaces:**
- Pertahankan filter, upload, daftar arsip, edit, dan aksi file saat ini.
- Jangan ubah tab Folder Dokumen global untuk modul lain.

- [x] Tambahkan test bahwa menu Arsip langsung menampilkan daftar Semua Berkas dan tidak menampilkan label **Arsip Dokumen** atau **Folder Dokumen**.
- [x] Jalankan test baru dan pastikan gagal pada markup sekarang.
- [x] Ubah konfigurasi/render khusus Arsip agar hanya daftar Semua Berkas tampil; default tab global untuk modul lain tetap.
- [x] Jalankan test Arsip dan test smoke untuk modul lain yang masih menggunakan tab folder.

### Verifikasi Akhir

- [x] Jalankan suite terkait seluruh tiga area.
- [x] Jalankan `php artisan test` — 153 passed, 651 assertions.
- [x] Jalankan `npm run build` — berhasil; Vite memberi peringatan opsional bahwa paket `fontaine` tidak terpasang.
- [x] Periksa `git diff` dan `git status`; file untracked pengguna tidak masuk staging.
- [x] Commit granular per bagian dengan pesan Bahasa Indonesia.
