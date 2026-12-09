# Impor FA Asli, Riwayat Periode, dan Grafik Realisasi — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) atau superpowers:executing-plans untuk mengerjakan plan ini task-by-task. Setiap langkah memakai checkbox (`- [ ]`).

**Goal:** Operator mengunggah FA asli `.xlsx`, sistem mengekstrak 20 baris ringkasan yang bisa diperiksa/diedit, menyimpan riwayat per periode, dan menampilkan grafik realisasi plus alert di menu Keuangan.

**Architecture:** Dua tabel snapshot baru (`budget_fa_imports`, `budget_fa_rows`) berdiri di samping tabel `budget_*` existing. Action OpenSpout mengekstrak baris dan menyimpan berkas lewat `StoreFile`. Komponen Livewire mengelola draf → terbit. `FaSummaryService` menggabungkan snapshot aktif ke KPI dan data grafik existing.

**Tech Stack:** Laravel 13, PHP 8.3, Livewire 4, OpenSpout 4.32, Chart.js 4 via CDN, MySQL, Pest/PMB test (`php artisan test`).

**Spec:** `docs/superpowers/specs/2026-12-10-fa-import-riwayat-grafik-design.md`

## Global Constraints

- Bahasa Indonesia untuk komentar kode dan pesan commit.
- **Dilarang push langsung ke `main`.** Kerja di branch `feat/impor-fa-grafik-realisasi`, lalu buat Pull Request dan tunggu review/merge pengguna.
- `openspout/openspout` sudah ada di `composer.lock` v4.32; tambahkan sebagai require eksplisit `^4.23`, jangan upgrade mayor, jangan tambah library lain.
- Chart.js **CDN saja** (`https://cdn.jsdelivr.net/npm/chart.js@4`), mengikuti pola `employee-directory.blade.php`.
- Aturan ekstraksi: kode diawali `GG` (case-insensitive) **atau** `FAN.ZZ1`, `EBD.955`, `WA.2886`; kode di kolom B atau C; lewati `*LOCK`.
- Total KPI dari baris `JUMLAH SELURUHNYA` (Y9/AD9 pada file asli, fallback Z9/AE9), **bukan** jumlah baris ringkasan.
- Alert: `persentase < 50` → merah "Realisasi rendah"; `50 ≤ persentase < 75` → oranye "Perlu perhatian".
- Catatan persis: `untuk melihat detailnya silahkan buka FA detail terbaru`.
- Satu snapshot `published` per tahun; publikasi mengarsipkan snapshot lain tahun yang sama.
- Sebelum selesai: `php artisan test` seluruh lulus dan `npm run build` sukses; tidak ada `console.log`/debug; tidak ada secret di kode.

## Review Focus

- Baris 9 bergeser satu kolom (Y9/AD9) → test parser memastikan total 8.521.801.000 / 8.091.567.127 / 428.438.873, bukan nol (Task 2).
- Kode pengecualian ada di kolom C dan baris catatan `*Lock Pagu` menyamar sebagai kode → test parser memastikan 20 baris dan tidak ada baris `*` (Task 2).
- Publikasi dua snapshot tahun yang sama → test memastikan hanya satu `published` dan yang lama `archived` (Task 4).
- Snapshot aktif menggantikan KPI manual → test halaman Keuangan memastikan `current_ceiling` = `total_pagu` dan `latest_revision_number` tidak dipakai (Task 5).
- Alert dan catatan tidak hilang saat data di-refresh Livewire → test blade memastikan badge, banner hitungan, dan kalimat catatan hadir (Task 5).

---

### Task 1: Skema snapshot FA dan model

**Files:**
- Create: `database/migrations/2026_12_10_000001_create_budget_fa_imports_table.php`
- Create: `database/migrations/2026_12_10_000002_create_budget_fa_rows_table.php`
- Create: `app/Domain/Finance/Models/BudgetFaImport.php`
- Create: `app/Domain/Finance/Models/BudgetFaRow.php`
- Test: `tests/Feature/FaImportTest.php`

**Interfaces:**
- `BudgetFaImport`: konstanta `STATUS_DRAFT = 'draft'`, `STATUS_PUBLISHED = 'published'`, `STATUS_ARCHIVED = 'archived'`; relasi `rows()` (hasMany `BudgetFaRow`), `sourceFile()` (belongsTo `File`), `uploader()` (belongsTo `User`); `public static function activeForYear(int $year): ?self`; `public function totals(): array`.
- `BudgetFaRow`: `import()` belongsTo `BudgetFaImport`; cast `persentase` dan semua nominal ke `float`, `is_included` ke `bool`.

- [ ] **Step 1: Buat branch kerja**

```bash
git checkout -b feat/impor-fa-grafik-realisasi
```

- [ ] **Step 2: Tulis test skema dan relasi**

Dalam `tests/Feature/FaImportTest.php`, `RefreshDatabase`, buat test `test_snapshot_tables_and_relations_are_available`: `Schema::hasColumns()` untuk semua kolom di spec (termasuk `year`, `period_label`, `version`, `status`, `total_persentase`, `is_included`, `sort_order`), buat `BudgetFaImport` + dua `BudgetFaRow`, assert `assertCount(2, $import->rows)`, `assertEquals(94.95, $import->totals()['total_persentase'])`, `assertNull(BudgetFaImport::activeForYear(2026))`.

- [ ] **Step 3: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FaImportTest`
Expected: FAIL (`Table budget_fa_imports tidak ada` / class tidak ditemukan).

- [ ] **Step 4: Buat dua migrasi aditif**

`budget_fa_imports`: `id`, `year` smallint, `period_label` varchar(100), `period_date` date nullable, `version` unsignedSmallInt default 1, `status` varchar(20) default `draft`, `source_file_id` bigint unsigned nullable FK `files`, `total_pagu`/`total_lock`/`total_realisasi_lalu`/`total_realisasi_ini`/`total_realisasi` decimal(18,2) default 0, `total_persentase` decimal(5,2) default 0, `total_sisa` decimal(18,2) default 0, `notes` text nullable, `published_at` timestamp nullable, `uploaded_by` FK `users`, timestamps; indeks `(year, status)` dan `(period_date, version)`.
`budget_fa_rows`: `id`, `budget_fa_import_id` FK cascade, `code` varchar(50), `label` text, `level` varchar(20), delapan kolom nominal/persentase decimal, `is_included` boolean default true, `sort_order` unsignedSmallInt, timestamps.

- [ ] **Step 5: Buat model beserta relasi dan helper**

`activeForYear()` mengembalikan baris `status = published` untuk `year` tersebut, `orderByDesc('published_at')` lalu `first()`. `totals()` mengembalikan array delapan kunci total yang sudah di-cast float.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FaImportTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add database/migrations app/Domain/Finance/Models tests/Feature/FaImportTest.php
git commit -m "feat: tambah tabel snapshot impor FA dan model terkait"
```

---

### Task 2: Action parser FA dan fixture test

**Files:**
- Create: `app/Domain/Finance/Exceptions/InvalidFaFileException.php`
- Create: `app/Domain/Finance/Actions/ImportFaDetailAction.php`
- Create: `tests/Support/FaExcelFixture.php`
- Modify: `composer.json` (tambah `"openspout/openspout": "^4.23"` ke `require`)
- Modify: `tests/Feature/FaImportTest.php`

**Interfaces:**
- `ImportFaDetailAction::handle(UploadedFile $upload): BudgetFaImport` — menyimpan berkas via `StoreFile`, membuat 20 `BudgetFaRow`, mengembalikan snapshot `draft`; melempar `InvalidFaFileException` sebelum ada penulisan bila validasi gagal.
- `FaExcelFixture::make(array $overrides = []): UploadedFile` — membuat `.xlsx` OpenSpout dengan header, 9 baris ringkasan, catatan `*Lock Pagu`, dan baris 9 total dengan angka di Y9/AD9. Override: `total_realisasi`, `total_sisa`, `header_pertama`, `periode`, `tambah_baris`.

- [ ] **Step 1: Tulis test parser (draft, ekstraksi, total, validasi)**

Tambahkan ke `FaImportTest`:
- `test_parser_menghasilkan_dua_puluh_baris_ringkasan`: panggil action dengan fixture, assert `assertCount(20, $import->rows)`, kode mengandung `GG`, `GG.2902`, `FAN.ZZ1`, `EBD.955`, `WA.2886`; tidak ada kode diawali `*`; `level` `GG` = `program`, `EBD.955` = `kegiatan`.
- `test_total_diambil_dari_baris_sembilan_bukan_dari_jumlah_baris`: assert `total_pagu == 8521801000.0`, `total_realisasi == 8091567127.0`, `total_sisa == 428438873.0`, `total_persentase == 94.95`; baris `GG.2897` `persentase == 67.13`.
- `test_berkas_dengan_header_salah_ditolak`: override `header_pertama`, expect `InvalidFaFileException`, assert `Storage::disk('local')->files('fa-imports')` kosong dan `BudgetFaImport::count() === 0`.
- `test_berkas_dengan_total_hilang_ditolak`: override `total_realisasi` null, expect exception.
- `test_kode_duplikat_ditandai_nonaktif`: override `tambah_baris` dengan baris kode `GG.2902` kedua; assert 21 baris tersimpan dan baris duplikat terakhir `is_included === false`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FaImportTest`
Expected: FAIL (`Class ImportFaDetailAction tidak ditemukan`).

- [ ] **Step 3: Buat fixture dengan OpenSpout Writer**

`FaExcelFixture::make()` menulis: baris 1 `LAPORAN KETERSEDIAAN DANA DETAIL TA 2026`, baris 3 `Periode Desember 2026`, baris 7 label header pada indeks 0/17/19/21/28, baris 8 label `Periode Lalu`, `Periode Ini`, `s.d. Periode`, `%` pada indeks 21/23/25/28, baris 9 `JUMLAH SELURUHNYA` dengan Q=8521801000, S=1795000, W=7986001513, X=105565614, Y=8091567127, AC=0.9495, AD=428438873; 20 baris ringkasan dengan kode di indeks 1 (B) atau 2 (C), label di indeks 3/8/10, angka di indeks 16/18/22/23/25/28/30; satu baris `B = '*Lock Pagu adalah ...'`. Kembalikan `UploadedFile` bertype `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`.

- [ ] **Step 4: Implementasikan action parser**

`handle()` membaca baris dengan `OpenSpout\Reader\XLSX\Reader`, `getSheetIterator()` → `getRowIterator()` → `getCells()` → `trim((string) $cell->getValue())` (pola `ImportSimpegXlsAction::readXlsxRows()`). Validasi 4 butir spec sebelum tulis. Ekstraksi sesuai Global Constraints. Kode yang sudah pernah diambil disimpan sebagai baris tambahan dengan `is_included = false` agar operator memutuskan. Simpan berkas dengan `StoreFile::handle($upload, 'fa-imports', 'keuangan', 'Impor FA '.$periodLabel, null, auth()->id())`. Buat `BudgetFaImport` dengan `year`, `period_label`, `period_date`, `version` = maks versi periode + 1, totals, `status = draft`, `uploaded_by`.

- [ ] **Step 5: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FaImportTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add composer.json app/Domain/Finance tests/Support/FaExcelFixture.php tests/Feature/FaImportTest.php
git commit -m "feat: tambah parser ekstraksi baris ringkasan FA"
```

---

### Task 3: Penentu level alert realisasi

**Files:**
- Create: `app/Domain/Finance/Support/RealizationAlert.php`
- Modify: `tests/Feature/FaImportTest.php`

**Interfaces:**
- `RealizationAlert::level(float $persentase): ?string` → `'red'`, `'orange'`, atau `null`.
- `RealizationAlert::label(string $level): string` → `'Realisasi rendah'` / `'Perlu perhatian'` / `''`.
- `RealizationAlert::LOW_THRESHOLD = 50.0`, `WATCH_THRESHOLD = 75.0`.

- [ ] **Step 1: Tulis test ambang**

`test_alert_menggunakan_ambang_lima_puluh_tujuh_puluh_lima`: `(16.5) => red`, `(35.9) => red`, `(49.99) => red`, `(50) => orange`, `(67.1) => orange`, `(74.99) => orange`, `(75) => null`, `(98.4) => null`; label sesuai spec.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FaImportTest`
Expected: FAIL (`Class RealizationAlert tidak ditemukan`).

- [ ] **Step 3: Implementasikan helper murni**

Tanpa state, tanpa dependency Laravel.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FaImportTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Domain/Finance/Support/RealizationAlert.php tests/Feature/FaImportTest.php
git commit -m "feat: tambah ambang alert realisasi rendah"
```

---

### Task 4: Komponen Livewire unggah, periksa, edit, terbit, riwayat

**Files:**
- Create: `app/Livewire/Portal/Finance/FaImportManager.php`
- Create: `resources/views/livewire/portal/finance/fa-import-manager.blade.php`
- Modify: `tests/Feature/FaImportTest.php`

**Interfaces:**
- Props: `public int $year`, `public $faUpload`, `public array $rows = []`, `public array $totals = []`, `public ?int $currentImportId = null`, `public array $history = []`, `public ?string $selectedPeriodLabel = null`.
- Method: `upload(): void`, `saveDraft(): void`, `publish(): void`, `addRow(): void`, `removeRow(int $index): void`, `loadImport(int $importId): void`, `duplicate(int $importId): void`, `activate(int $importId): void`.
- Semua method tulis memanggil `authorizeManage()` (`keuangan.manage` atau `system.manage_users`, pola `FinanceDashboard`); `mount()`/`render()` hanya butuh `keuangan.view`.

- [ ] **Step 1: Tulis test alur impor**

Tambahkan ke `FaImportTest`, `Livewire::actingAs($admin)->test(FaImportManager::class, ['year' => 2026])`:
- `test_admin_dapat_unggah_dan_melihat_pratinjau`: `set('faUpload', UploadedFile::fake()->createWithContent('fa.xlsx', file_get_contents(FaExcelFixture path)))` → `call('upload')` → `assertHasNoErrors()`, assert DB `budget_fa_imports.status = draft`, `budget_fa_rows` 20 baris, `$rows[0]['code'] === 'GG'`, `Storage::disk('local')->assertExists(...)`.
- `test_admin_dapat_mengedit_baris_dan_menyimpan_draf`: setelah upload, `set('rows.1.label', 'Uraian koreksi')->call('saveDraft')`, assert DB berubah dan status tetap `draft`.
- `test_publikasi_mengarsipkan_snapshot_tahun_lain_dan_duplikat_membuat_versi_baru`: terbitkan snapshot, buat snapshot lain tahun 2026, terbitkan, assert satu `published` dan satu `archived`; `call('duplicate', archivedId)` → draft baru `version` naik; `call('activate', archivedId)` → archived kembali published tanpa versi baru.
- `test_validasi_publikasi`: `rows` semua `is_included=false` atau `totals.total_pagu=0` → `call('publish')->assertHasErrors()`.
- `test_akses_dibatasi`: user tanpa `keuangan.manage` `call('upload')->assertForbidden()`; user `keuangan.view` `assertOk()` saat render.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FaImportTest`
Expected: FAIL (`Class FaImportManager tidak ditemukan`).

- [ ] **Step 3: Implementasikan komponen**

`upload()` validasi `faUpload` (`required|file|mimes:xlsx,xls|max:20480`), panggil action, lalu isi `$rows` dari `$import->rows` dengan kunci `id`, `code`, `label`, `level`, `pagu_revisi`, `lock_pagu`, `realisasi_periode_lalu`, `realisasi_periode_ini`, `realisasi_kumulatif`, `persentase`, `sisa`, `is_included`. `saveDraft()` menulis perubahan ke `BudgetFaRow` dan total ke `BudgetFaImport`. `publish()` memvalidasi minimal satu `is_included` dan total pagu > 0, lalu dalam transaksi mengarsipkan `published` lain tahun yang sama dan menandai snapshot ini `published`. `duplicate()`/`activate()` sesuai spec. `loadImport()` mengisi ulang props dari snapshot (read-only bila bukan draft).

- [ ] **Step 4: Buat blade komponen**

Form unggah, tabel pratinjau dengan `wire:model="rows.{{ $index }}.…"`, checkbox `is_included`, tombol Tambah/Hapus Baris, Simpan Draf, Terbitkan, tabel riwayat dengan aksi Lihat/Duplikat/Jadikan aktif. Badge memakai `RealizationAlert::level()`/`label()` dengan kelas `bg-danger/10 text-danger` dan `bg-bps-orange-500/10 text-bps-orange-700`. Sertakan persis `untuk melihat detailnya silahkan buka FA detail terbaru` di bawah tabel riwayat.

- [ ] **Step 5: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FaImportTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Finance resources/views/livewire/portal/finance tests/Feature/FaImportTest.php
git commit -m "feat: tambah kelola impor FA, edit baris, dan riwayat published"
```

---

### Task 5: Integrasi tab, KPI, grafik, banner alert, dan catatan di menu Keuangan

**Files:**
- Create: `app/Domain/Finance/Services/FaSummaryService.php`
- Modify: `app/Livewire/Portal/Finance/FinanceDashboard.php`
- Modify: `resources/views/livewire/portal/finance/finance-dashboard.blade.php`
- Modify: `tests/Feature/FaImportTest.php`

**Interfaces:**
- `FaSummaryService::applyToSummary(array $summary, BudgetFaImport $import): array` — menimpa `current_ceiling`, `total_realizations`, `remaining_budget`, `realization_percentage`, menambah `fa_period_label`, `fa_lock`, `fa_realisasi_lalu`, `fa_realisasi_ini`, dan `latest_revision_number = null`.
- `FaSummaryService::chartData(BudgetFaImport $import): array` — kunci `labels`, `pagu`, `realisasi`, `persentase`, `sisa`, `alert_count`, `programs` (tiap program: `code`, `label`, `pagu`, `realisasi`), hanya baris `level = kegiatan` dan `is_included = true`.
- `FinanceDashboard`: tambah props `public ?array $faChart = null`, `public ?string $faPeriodLabel = null`; `loadSummary()` menggabungkan `BudgetSummaryService` dengan snapshot aktif tahun terpilih.

- [ ] **Step 1: Tulis test integrasi**

Tambahkan ke `FaImportTest`:
- `test_kpi_memakai_snapshot_aktif`: seed `BudgetYear` 2026 + import published dengan totals contoh; `Livewire::test(FinanceDashboard::class)` → `assertViewHas('summary', fn ($s) => $s['current_ceiling'] === 8521801000.0 && $s['total_realizations'] === 8091567127.0 && $s['remaining_budget'] === 428438873.0 && $s['fa_period_label'] === 'Desember 2026')`.
- `test_grafik_dan_alert_tampil`: `assertViewHas('faChart', fn ($c) => count($c['labels']) === 19 && $c['alert_count'] === 2)`; `assertSee('Grafik Realisasi')`, `assertSee('2 kegiatan memiliki realisasi di bawah 50%')`, `assertSee('untuk melihat detailnya silahkan buka FA detail terbaru')`.
- `test_tanpa_snapshot_kpi_tetap_memakai_service_lama`: tanpa import, `faChart` null dan KPI `current_ceiling` dari `BudgetSummaryService`.
- `test_tab_impor_fa_tersedia`: `assertSee('Impor FA')`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FaImportTest`
Expected: FAIL (`Class FaSummaryService tidak ditemukan` / view tidak mengandung teks).

- [ ] **Step 3: Implementasikan FaSummaryService**

`applyToSummary()` dan `chartData()` murni dari model; `programs` diambil dari baris `level = program` (kode `GG`), `alert_count` = jumlah baris kegiatan dengan `persentase < 50`.

- [ ] **Step 4: Ubah FinanceDashboard**

`loadSummary()` memanggil `BudgetSummaryService`, lalu `BudgetFaImport::activeForYear($selectedYear)`; bila ada, `FaSummaryService::applyToSummary()` dan isi `$faChart`/`$faPeriodLabel`. `updatedSelectedYear()` sudah memanggil `loadSummary()`, biarkan.

- [ ] **Step 5: Ubah blade Keuangan**

Tambah tombol tab ke-4 `Impor FA` (`wire:click="$set('activeTab', 4)"`) dan blok `@if ($activeTab === 4) <livewire:portal.finance.fa-import-manager :year="$selectedYear" /> @endif`. Di tab 1, setelah KPI, tambahkan canvas `faRealizationChart` + banner alert + catatan persis. KPI: bila `$faPeriodLabel` ada, sembunyikan badge "Revisi ke-" dan tampilkan baris keterangan Lock/Periode Lalu/Periode Ini. Script Chart.js `@once` memakai pola `new Chart(document.getElementById('faRealizationChart'), {type:'bar', ...})` dengan data `{!! json_encode($faChart['pagu'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}` dan refresh via `Livewire.hook('morphed')`.

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FaImportTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Domain/Finance/Services/FaSummaryService.php app/Livewire/Portal/Finance/FinanceDashboard.php resources/views/livewire/portal/finance tests/Feature/FaImportTest.php
git commit -m "feat: tampilkan grafik realisasi, alert, dan KPI dari snapshot FA"
```

---

### Task 6: Dashboard eksekutif, PRD aditif, dan verifikasi akhir

**Files:**
- Modify: `app/Http/Controllers/Portal/DashboardController.php`
- Modify: `resources/views/portal/dashboard.blade.php`
- Modify: `PRD.md`
- Modify: `tests/Feature/DashboardExecutiveTest.php`

**Interfaces:**
- `BudgetFaImport::activeForYear(int $year): ?BudgetFaImport` (dari Task 1).

- [ ] **Step 1: Tulis test dashboard eksekutif**

`test_dashboard_eksekutif_memakai_total_snapshot`: seed `RbacSeeder`, `BudgetYear` 2026, import published; `actingAs(admin)->get(route('dashboard'))->assertOk()->assertViewHas('budgetSummary', fn ($b) => $b['current_ceiling'] === 8521801000.0 && $b['total_realizations'] === 8091567127.0)`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: FAIL (nilai masih dari `BudgetSummaryService`).

- [ ] **Step 3: Sesuaikan controller dan blade**

Di `DashboardController`, setelah menyusun `budgetSummary`, bila `BudgetFaImport::activeForYear(now()->year)` ada, panggil `app(FaSummaryService::class)->applyToSummary($budgetSummary, $import)` (Task 5). Blade tetap tanpa grafik baru.

- [ ] **Step 4: Tambah PRD aditif**

Tambah bagian `### 9.12 Impor FA Asli dan Grafik Realisasi (Aditif — Desember 2026)` di akhir `PRD.md` (setelah 9.11): aturan `GG` + pengecualian, alur unggah–periksa–terbit, riwayat per periode, alert 50%/75%, catatan persis, grafik Pagu vs Realisasi. Jangan hapus/ganti bagian lama.

- [ ] **Step 5: Jalankan seluruh test dan build**

Run: `php artisan test`
Expected: PASS (semua test, termasuk 124 existing).
Run: `npm run build`
Expected: sukses tanpa error.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/Portal/DashboardController.php resources/views/portal/dashboard.blade.php PRD.md tests/Feature/DashboardExecutiveTest.php docs/superpowers
git commit -m "docs: selaraskan dashboard eksekutif dan PRD dengan impor FA"
```

- [ ] **Step 7: Buat Pull Request (jangan push ke main)**

```bash
git push -u origin feat/impor-fa-grafik-realisasi
gh pr create --base main --head feat/impor-fa-grafik-realisasi --title "feat: impor FA asli, riwayat periode, dan grafik realisasi" --body "Impor .xlsx asli → ekstraksi 20 baris → edit/terbit → riwayat per tahun → grafik + alert realisasi < 50%."
```

Jika `gh` tidak terautentikasi, laporkan branch dan minta pengguna membuka PR manual. Tunggu review/merge pengguna sebelum deploy.
