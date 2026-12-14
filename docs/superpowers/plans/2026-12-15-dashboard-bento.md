# Komposisi Dashboard Bento Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menata ulang komposisi Dashboard Eksekutif menjadi bento berbaris yang rapi: hero dengan ringkasan anggaran, KPI, kartu monitoring sejajar, tiga panel setara, dan Akses Cepat full-width.

**Architecture:** Hanya mengubah markup Blade dan kelas Tailwind pada dua file view. Tidak ada perubahan data, komponen, atau dependency. Urutan section ditata ulang; kartu monitoring memakai grid breakpoint eksplisit agar tidak ada kartu menggantung.

**Tech Stack:** Laravel Blade, Tailwind CSS 4, Livewire 4 (komponen monitoring yang sudah ada).

**Spec:** `docs/superpowers/specs/2026-12-15-dashboard-bento-design.md`

## Global Constraints

- Tanpa library/dependency baru; tanpa JS baru.
- Komentar kode dan pesan commit Bahasa Indonesia.
- Palet BPS dan kelas `bps-tricolor-bar`, `bg-bps-blue-600`, `bg-bps-green-600`, `bg-bps-orange-500` harus tetap muncul (diasert `DashboardExecutiveTest`).
- Blok Pagu & Realisasi hanya tampil bila `$budgetSummary !== null && $ceiling > 0`; tautan Detail hanya untuk `keuangan.view`.
- Data dan query tidak berubah; hanya komposisi tampilan.

## Review Focus

- Lebar 768px: tidak ada kartu monitoring tunggal menggantung di baris terakhir.
- Lebar 1024px: tiga panel (Komposisi, Agenda, Pengumuman) tidak menyisakan kolom kosong besar.
- Data anggaran kosong: hero tetap rapi tanpa blok kosong.
- Daftar nama "Belum" panjang: tinggi kartu monitoring tetap sama dan tombol rata bawah.
- Tile Akses Cepat 7 item: tidak pecah menjadi baris 6+1 pada desktop lebar.

---

### Task 1: Hero dengan ringkasan anggaran dan KPI rapi

**Files:**
- Modify: `resources/views/portal/dashboard.blade.php:2-25` (hero) dan `:27-104` (KPI)
- Modify: `resources/views/portal/dashboard.blade.php:279-307` (hapus section Pagu & Realisasi bawah)
- Test: `tests/Feature/DashboardExecutiveTest.php`

**Interfaces:**
- Consumes: variabel view `$greetingName`, `$now`, `$budgetSummary`, `$ceiling`, `$realization`, `$percentage`, `$metrics`.
- Produces: hero memuat teks "Pagu & Realisasi" sebelum komponen `<livewire:portal.monitoring.monitoring-cards />`.

- [ ] **Step 1: Tambah assertion urutan ke test dashboard**

Di `tests/Feature/DashboardExecutiveTest.php`, pada test yang sudah memuat data anggaran, tambahkan:

```php
->assertSeeInOrder(['Pagu & Realisasi', 'Monitoring Kepatuhan']);
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: FAIL — "Pagu & Realisasi" saat ini berada setelah "Monitoring Kepatuhan".

- [ ] **Step 3: Pindahkan ringkasan anggaran ke hero dan rapikan KPI**

Ubah hero menjadi dua zona: kiri sapaan; kanan tanggal + blok `Pagu & Realisasi` ringkas (pagu mono, bar tipis, `Realisasi Rp … · {{ percentage }}%`, tautan Detail bila berizin). Hapus section Pagu & Realisasi di akhir file. Ubah grid KPI menjadi `grid-cols-2 sm:grid-cols-3 xl:grid-cols-5`; beri kartu terakhir kelas `col-span-2 sm:col-span-1` agar tidak menggantung pada 2 kolom.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/portal/dashboard.blade.php tests/Feature/DashboardExecutiveTest.php
git commit -m "feat: rapikan hero dan KPI dashboard"
```

---

### Task 2: Kartu monitoring sejajar dan setinggi sama

**Files:**
- Modify: `resources/views/livewire/portal/monitoring/monitoring-cards.blade.php`
- Test: `tests/Feature/MonitoringDashboardTest.php`

**Interfaces:**
- Consumes: komponen `MonitoringCards` dan data `$cards` (tidak berubah).
- Produces: grid kartu `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4`; nama pegawai dibatasi `line-clamp-2`.

- [ ] **Step 1: Tambah assertion kelas grid dan line-clamp**

Di `tests/Feature/MonitoringDashboardTest.php` pada test agregat, tambahkan:

```php
->assertSee('xl:grid-cols-4')
->assertSee('line-clamp-2');
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringDashboardTest`
Expected: FAIL — kelas lama `xl:grid-cols-3`, belum ada `line-clamp-2`.

- [ ] **Step 3: Ganti grid dan rapikan tinggi kartu**

Ganti grid kartu menjadi `grid gap-4 sm:grid-cols-2 xl:grid-cols-4`; pastikan `article` memakai `h-full`; bungkus daftar nama "Belum" dengan `line-clamp-2`; pastikan footer tombol tetap `mt-auto`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test --filter=MonitoringDashboardTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/portal/monitoring/monitoring-cards.blade.php tests/Feature/MonitoringDashboardTest.php
git commit -m "feat: sejajarkan kartu monitoring dashboard"
```

---

### Task 3: Tiga panel setara dan Akses Cepat full-width

**Files:**
- Modify: `resources/views/portal/dashboard.blade.php:109-277`
- Test: `tests/Feature/DashboardExecutiveTest.php`

**Interfaces:**
- Consumes: `$employeeComposition`, `$agendaToday`, `$announcements`, dan rute modul yang sudah ada.
- Produces: urutan section Komposisi → Agenda → Pengumuman → Akses Cepat.

- [ ] **Step 1: Tambah assertion urutan panel**

Di test dashboard tambahkan:

```php
->assertSeeInOrder(['Komposisi Pegawai Aktif', 'Agenda Hari Ini', 'Pengumuman Terbaru', 'Akses Cepat 7 Modul Prioritas']);
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: FAIL — saat ini Akses Cepat berada sebelum Pengumuman.

- [ ] **Step 3: Susun ulang baris panel dan pintasan**

Ganti grid dua kolom dengan satu grid `lg:grid-cols-3` berisi Komposisi, Agenda, dan Pengumuman (tiap section `flex h-full flex-col`). Pindahkan Akses Cepat ke section full-width setelahnya dengan tile `grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/portal/dashboard.blade.php tests/Feature/DashboardExecutiveTest.php
git commit -m "feat: seimbangkan panel dan pintasan dashboard"
```

---

### Task 4: Verifikasi penuh dan build

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test`
Expected: seluruh test PASS.

- [ ] **Step 2: Build aset**

Run: `npm run build`
Expected: sukses, `public/build/manifest.json` diperbarui.

- [ ] **Step 3: Periksa diff**

Run: `git status --short; git diff --check`
Expected: hanya view dashboard/monitoring, test, dan dokumen desain/rencana yang berubah.

- [ ] **Step 4: Commit dokumen**

```bash
git add docs/superpowers/specs/2026-12-15-dashboard-bento-design.md docs/superpowers/plans/2026-12-15-dashboard-bento.md
git commit -m "docs: catat desain komposisi dashboard bento"
```
