# Dashboard Eksekutif & Data Pegawai — Plan Implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Dashboard Eksekutif tersusun eksekutif + data pegawai bulan MEI 2026 yang terbaru, lebih hangat.

**Architecture:** Controller Laravel, view Blade + Tailwind 4, Excel via OpenSpout (xlsx-konversi, bukan dependensi baru).

**Tech Stack:** Laravel 13 + Livewire 4 + Tailwind 4, OpenSpout (sedang ada), phpoffice/phpword.

**Spec:** PRD.md bagian 5.1 "Dashboard Eksekutif (Perbaikan, Desember 2026)" — sebagai sumber kebenaran (sudah ditambah disetujui pengguna).

## Global Constraints

- Selalu dalam Bahasa Indonesia, pernyataan kode & pesan commit.
- Tidak menambah dependency; tidak ubah sidebar/menu/portal lain; tidak buat akun login baru saat impor.
- Uploads: batas 50 MB di folder `storage/app/import/`.

## Task 1: Seeder & Import Data Pegawai MEI 2026

**Files:**
- Create: `database/seeders/EmployeeMei2026Seeder.php` — updateOrCreate di `employees` by NIP, status = PNS/PPPK/CPNS/Lainnya. Silently skip jika file missing.
- Create: `Daftar_Pegawai_KONDISI_MEI_2026.xlsx` — convert `Daftar Pegawai KONDISI MEI 2026.xls` via Excel COM ke xlsx.
- Modify: `database/seeders/DatabaseSeeder.php` — tambah EmployeeMei2026Seeder.
- Test: `tests/Feature/EmployeeMei2026SeederTest.php` — employee dengan NIP `199408092022031003` (Agusten Henro Rumahorbo) exist dengan status PNS; employee di update (Lukmi Hidayat, grade II/d — ganti dari data lama).

- [ ] **Step 1: tulis test (RED)** — run: `php artisan test tests/Feature/EmployeeMei2026SeederTest.php` → gagal (class tidak ada).
- [ ] **Step 2: konversi .xls → .xlsx** — `$env:TEMP\pegawai_mei_2026.xlsx` → kopi ke root `Daftar_Pegawai_KONDISI_MEI_2026.xlsx`.
- [ ] **Step 3: implement `EmployeeMei2026Seeder`** — mapping kolom: [1]=NIP, [2]=Nama, [3]=Jabatan (position firstOrCreate), [6]=Gol.Akhir (grade firstOrCreate), [8]=Status, [10]=TMT CPNS, [7]=TMT Gol (rank_start_date), [9]=Pend.(SK) education. Map status selain PNS/PPPK/CPNS ke status kustom, serta pilih Grade dari tabel grades (firstOrCreate).
- [ ] **Step 4: jalankan test → PASS.**
- [ ] **Step 5: add ke DatabaseSeeder, commit (small)**, push.
- [ ] **Step 6: aplikasi seeding ke dev MySQL** — `php artisan db:migrate:fresh --seed` atau langsung `php artisan db:seed --class=EmployeeMei2026Seeder`, verifikasi di MySQL: `SELECT count(*) FROM employees;` — harusnya 22 (20 + Super Admin + Agusten).
- [ ] **Step 7: revert ke SQLite** — `php artisan test`.

## Task 2: Dashboard Eksekutif Rebuild

**Files:**
- Modify: `app/Http/Controllers/Portal/DashboardController.php` — tambah `agenda_today` (AgendaEvent hari ini), `announcements` (terbit, belum expired, limit 3), `employee_composition` (count by employment_status), `greeting_name` (employee?->name ?? username).
- Modify: `resources/views/portal/dashboard.blade.php` — rebuild: hero header (greeting + date) → KPI strip (5 cards) → baris 2 kolom (kiri: Komposisi Pegawai bars + Akses Cepat 7; kanan: Agenda Hari Ini + Pengumuman Terbaru riil) → panel Pagu & Realisasa tambat.
- Test: `tests/Feature/DashboardExecutiveTest.php` — assert: sapaan shows name pegawai; agenda hari ini event terlihat (buat AgendaEvent today); pengumuman terlihat; Komposisi Pegawai terlihat.

- [ ] **Step 1: tulis test (RED)** — run: `php artisan test tests/Feature/DashboardExecutiveTest.php` → gagal (assertion baru tidak ada: sapaan berupa nama employee, agenda/pengumuman/komposisi terlihat).
- [ ] **Step 2: implement controller** — views return 5 vars; employees, announcements, agenda_today queries.
- [ ] **Step 3: rebuild view** — hierarki eksekutif dengan cards, bars, empty states berbasis data.
- [ ] **Step 4: jalankan test → PASS.**

## Task 3: Final Verification

- [ ] `php artisan test` (full suite) → semua pass.
- [ ] `npm run build` → berhasil.
- [ ] Manual: login `superadmin` @ MySQL, buka Dashboard → periksa visual komposisi pegawai terisi dengan data Meiyi (PNS ~17, PPPK ~3, CPNS ~1).
- [ ] Review git diff & commit per-tugas.

## Review Focus

- Status pegawai selain PNS/PPPK/CPNS (Data Maler/etc.) — mapping ke "Lainnya".
- Employee yang hilang di file (buat/ubah salah satu employee lama) — updateOrCreate by NIP memastikan update.
- Employee null untuk pengguna tanpa employee → fallback greeting ke username.
