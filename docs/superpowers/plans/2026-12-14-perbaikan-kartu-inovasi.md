# Perbaikan Kartu Inovasi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Membuat kartu inovasi dinamis tampil seperti kartu Generator Lembur, tanpa toolbar admin yang bertabrakan dengan ikon.

**Architecture:** Pertahankan komponen Livewire dan Blade yang ada. Kepala kartu dinamis tetap rasio 16:9 dengan panel aksen; toolbar CRUD dipindah ke area metadata di bawah judul. Aset CSS hasil build ikut diverifikasi dan dideploy karena kelas visual baru harus tersedia di produksi.

**Tech Stack:** Laravel 13, Livewire 4, Blade, Tailwind CSS/Vite, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-14-perbaikan-kartu-inovasi-design.md`

## Global Constraints

- Jangan mengubah tabel `innovations`, data produksi, URL, permission, atau route.
- Jangan menambah dependency atau aset ilustrasi baru.
- Komentar kode dan pesan commit menggunakan Bahasa Indonesia.
- Perubahan produksi hanya dilakukan setelah test dan build lulus.
- Backup file produksi sebelum upload; jangan unggah `.env` atau cache bootstrap.

## Review Focus

- Pengguna biasa tetap tidak melihat kontrol pengelolaan; diuji dengan test permission yang ada.
- Pengelola tetap dapat menonaktifkan, mengedit, dan menghapus; test harus mengunci keberadaan tiga action pada toolbar baru.
- Kartu dengan deskripsi kosong tetap mempertahankan CTA di bawah; template harus memakai `mt-auto` tanpa mengandalkan deskripsi.
- Kelas visual yang berasal dari konfigurasi aksen benar-benar masuk ke CSS hasil build; verifikasi dengan build dan pencarian output.
- Link kartu tetap membuka tab baru dengan `rel="noopener noreferrer"`; test tautan yang ada harus tetap lulus.

---

### Task 1: Rapikan markup kartu dinamis dan kontrak test

**Files:**
- Modify: `resources/views/livewire/portal/generator/innovation-index.blade.php:61-104`
- Modify: `tests/Feature/InnovationCatalogTest.php:202-250`
- Modify: `PRD.md:266` — catatan aditif setelah implementasi selesai

**Interfaces:**
- Consumes: `$accent`, `$icon`, `$innovation`, `$this->canManage` dari `InnovationIndex`.
- Produces: kartu dinamis dengan kepala `aspect-[16/9]`, ikon terpusat, judul/deskripsi terbatas, CTA `mt-auto`, dan toolbar admin terpisah dari kepala visual.

- [ ] **Step 1: Tulis test kontrak yang gagal**
  - Ubah test struktur kartu agar mencari toolbar admin di area metadata, bukan di dalam elemen kepala visual.
  - Kunci class penanda toolbar yang jelas, misalnya `innovation-admin-toolbar`, dan pastikan test pengguna biasa tidak melihat penanda tersebut.
  - Pertahankan assertion untuk `aspect-[16/9]`, `line-clamp-2`, `line-clamp-3`, `mt-auto pt-4`, `target="_blank"`, dan `rel="noopener noreferrer"`.

- [ ] **Step 2: Jalankan test terfokus untuk memastikan RED**
  - Jalankan `php artisan test --filter=InnovationCatalogTest`.
  - Expected: gagal karena toolbar masih berada di kepala visual dan penanda toolbar baru belum ada.

- [ ] **Step 3: Ubah markup Blade secara minimal**
  - Pertahankan kepala visual 16:9 dan ikon besar di tengah.
  - Hapus toolbar dari elemen panel visual.
  - Setelah judul/deskripsi, tambahkan toolbar kecil dengan class `innovation-admin-toolbar`, susunan horizontal yang rapi, label aksesibel, dan tiga action Livewire yang sama (`toggleActive`, `openEdit`, `deleteInnovation`).
  - Letakkan toolbar sebelum wrapper CTA; CTA tetap memakai `mt-auto pt-4` sehingga toolbar tidak menutupi ikon dan tidak mengubah alur aksi.
  - Gunakan warna netral untuk toolbar, aksen hanya pada hover, dan pertahankan `wire:confirm` untuk hapus.

- [ ] **Step 4: Jalankan test terfokus untuk GREEN**
  - Jalankan `php artisan test --filter=InnovationCatalogTest`.
  - Expected: seluruh test katalog lulus.

- [ ] **Step 5: Verifikasi CSS hasil build**
  - Jalankan `npm run build`.
  - Pastikan output CSS memuat utility yang dipakai oleh kartu, termasuk `aspect-[16/9]`, `bg-gradient-to-br`, dan kelas band aksen.
  - Jika utility yang berasal dari mapping PHP tidak muncul, ganti dengan mapping class statis di Blade atau safelist minimal; jangan menambah dependency.

- [ ] **Step 6: Jalankan verifikasi penuh**
  - Jalankan `php artisan test`.
  - Jalankan Pint pada file PHP/test terkait dan `git diff --check`.
  - Expected: semua test lulus, formatter lulus, dan diff bersih.

- [ ] **Step 7: Perbarui PRD dan commit**
  - Tambahkan catatan aditif bahwa toolbar pengelola dipindahkan ke metadata kartu dan aset CSS ikut dipastikan saat deploy.
  - Commit dengan `fix: rapikan tampilan kartu inovasi`.

### Task 2: Deploy dan verifikasi produksi

**Files:**
- Deploy: `app/Domain/Innovation/Support/InnovationCatalog.php`
- Deploy: `resources/views/livewire/portal/generator/innovation-index.blade.php`
- Deploy: aset `public/build/` yang dihasilkan oleh build

**Interfaces:**
- Consumes: commit hasil Task 1 dan hash aset build.
- Produces: tampilan kartu yang diperbarui di `/generator` tanpa migrasi database.

- [ ] **Step 1: Push commit ke `origin/main` setelah verifikasi lokal lulus**
- [ ] **Step 2: Tunggu CI GitHub berstatus Success untuk commit tersebut**
- [ ] **Step 3: Buat backup file runtime dan aset build produksi**
- [ ] **Step 4: Upload file PHP, Blade, dan aset `public/build/` terkait; jangan upload `.env` atau `bootstrap/cache/*.php`**
- [ ] **Step 5: Jalankan `php artisan optimize:clear && php artisan optimize` di produksi**
- [ ] **Step 6: Verifikasi hash file, `/login` HTTP 200, `/generator` HTTP 302, dan tidak ada error baru setelah waktu deploy**
