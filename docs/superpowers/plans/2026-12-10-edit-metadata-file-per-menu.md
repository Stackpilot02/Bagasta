# Edit Metadata File per Menu Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan aksi Edit metadata pada daftar file/dokumen yang relevan di menu asalnya tanpa mengubah file fisik lama.

**Architecture:** Gunakan form edit Livewire yang sudah ada jika tersedia dan tambahkan/sempurnakan tombol Edit pada daftar dokumen di menu asal file. Daftar Semua Berkas tetap read-only untuk view, preview, unduh, dan salin tautan. Perubahan metadata disimpan pada record pemilik, dengan otorisasi permission modul dan validasi relasi.

**Tech Stack:** Laravel, Livewire, Blade, PHPUnit, storage lokal yang sudah tersedia.

**Spec:** `docs/superpowers/specs/2026-12-10-edit-metadata-file-per-menu-design.md`

## Global Constraints

- Tidak menambah dependency atau migrasi database.
- Tidak menghapus, menimpa, atau mengganti file fisik saat Edit metadata.
- Edit harus memvalidasi permission menu asal dan relasi record.
- Bahasa Indonesia untuk komentar kode dan pesan commit.
- File untracked pengguna tidak boleh di-commit: `Laporan Fa Detail (edit).xlsx`, `Laporan Fa(asli).xlsx`, `README_sso.md`.

## Review Focus

- File dengan `source_module` restricted hanya dapat diedit oleh permission yang sesuai.
- Metadata tanggal kosong atau format tidak valid harus ditolak tanpa mengubah file.
- File tanpa relasi record pemilik tidak boleh menerima edit generik yang berisiko salah data.
- Simpan metadata tanpa upload ulang harus mempertahankan `file_id`, path, checksum, dan isi file.
- URL/tautan eksternal harus divalidasi dan tidak boleh menjadi XSS atau URL non-HTTP(S).

---

### Task 1: Arsip — Semua Berkas Read-only, Edit di Menu Asal

**Files:**
- Test: `tests/Feature/FileLibraryTest.php`, `tests/Feature/ArchiveManagementTest.php`.

- [x] Test bahwa Semua Berkas tidak menampilkan Edit, tetapi tetap menampilkan aksi view/preview/unduh — lulus tanpa perubahan view (memang sudah read-only).
- [x] Test menu asal Arsip dapat mengedit judul, nomor, tanggal tanpa mengubah `file_id` dan isi berkas — lulus tanpa perubahan kode.
- [x] Jalankan test Arsip/FileLibrary (17 test lulus).

### Task 2: Persuratan

**Files:**
- Test: `tests/Feature/CorrespondenceTest.php`.

- [x] Test edit nomor/tanggal surat masuk dan surat keluar, `file_id` tetap — lulus tanpa perubahan komponen.
- [x] Diverifikasi `openEdit()`/`save()` sudah mempertahankan `file_id` saat tanpa upload dan memeriksa `persuratan.manage`.
- [x] Test pembuatan surat tugas yang sempat tertimpa saat penyuntingan test dipulihkan.
- [x] Test Persuratan lulus.

### Task 3: Kepegawaian, Pusat Dokumen, Perencanaan & Hukum

**Files:**
- Test: `tests/Feature/EmployeeDocumentTest.php`, `tests/Feature/DocumentCenterTest.php`, `tests/Feature/PlanningLegalTest.php`.

- [x] Test isi berkas tetap sama untuk edit metadata kepegawaian sudah ada (hash + isi).
- [x] Test isi berkas tetap sama untuk Pusat Dokumen dan Perencanaan & Hukum saat upload kosong — ditambahkan.
- [x] Tidak perlu penyeragaman UI: form edit sudah memakai label/id dan menyembunyikan input berkas saat mode edit.
- [x] Edit dibatasi pada record menu asal (findOrFail per model); tidak ada jalur lintas modul.
- [x] Tiga suite lulus (12 test).

### Task 4: Folder Dokumen (Keuangan/Revisi dikecualikan)

**Files:**
- Test: `tests/Feature/ModuleFolderManagerTest.php`.

- [x] Test edit judul/deskripsi Folder Dokumen tanpa upload ulang dan `file_id` serta isi berkas tetap — lulus tanpa perubahan kode.
- [x] Keuangan/Revisi dikecualikan atas keputusan pengguna: panel revisi sengaja tidak tampil, jadi tidak ada menu asal untuk edit.
- [x] Suite Folder lulus; Finance tidak berubah sehingga cukup diverifikasi di suite penuh.

### Task 5: Verifikasi Akhir dan Dokumentasi

**Files:**
- Modify aditif: `PRD.md` (seksi 9.13), desain, rencana, ledger.

- [x] Seluruh test: 160 test (setelah test surat tugas dipulihkan), semua lulus.
- [x] Tidak ada perubahan view/aset, jadi `npm run build` tidak wajib diulang.
- [x] `git diff --check` bersih; tiga file untracked pengguna tidak di-stage.
- [x] Review mandiri: cakupan sesuai desain, tidak ada kode produksi yang diubah.
- [x] Commit dokumentasi dan test.
- [ ] Push setelah verifikasi hijau.

