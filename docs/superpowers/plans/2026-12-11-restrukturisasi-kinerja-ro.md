# Restrukturisasi Kinerja Berbasis RO Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengubah modul Kinerja dari entry datar menjadi lembar kerja terstruktur Sasaran Strategis → IKU → RO dengan lima jenis isian per RO, satu PIC, satu batas waktu, bukti per baris, serta ekspor Word/ZIP per RO dan jenis isian.

**Architecture:** Master `PerformanceOutput` (RO) berelasi ke `PerformanceIndicator`. `PerformancePeriod` menjadi konteks tahun/triwulan/Ketua Tim dan memiliki `PerformanceOutputEntry` per RO, yang memiliki `type`, teks, urutan, dan bukti. PIC tunggal serta deadline disimpan di unit RO-periode agar RO master dapat dipakai lintas periode. Entry lama dipertahankan dan dibaca melalui jalur kompatibilitas sampai migrasi data lama ditetapkan/diuji.

**Tech Stack:** Laravel 13, Livewire 4, Filament 5, Eloquent, PHPUnit, PhpWord, ZipArchive, storage disk `local`.

**Spec:** `docs/superpowers/specs/2026-12-11-restrukturisasi-kinerja-ro-design.md`

## Global Constraints

- Gunakan migration baru; jangan menghapus atau menimpa data lama tanpa strategi kompatibilitas yang diuji.
- Satu RO-periode memiliki tepat satu PIC aktif dari tabel `employees` dan satu tanggal batas waktu rencana tindak lanjut.
- RTL triwulan sebelumnya diisi manual; tidak ada penyalinan otomatis pada implementasi ini.
- Jenis isian tepat: `activity`, `obstacle`, `solution`, `follow_up`, `previous_quarter_follow_up`.
- Ekspor selalu scoped ke satu RO dan satu jenis isian; nama file memuat tahun, triwulan, kode RO, dan jenis isian.
- Bukti gambar melekat ke baris isian; PDF/Word/Excel tetap boleh menjadi bukti dan dicantumkan sebagai lampiran non-gambar.
- Validasi relasi Sasaran → IKU → RO wajib dilakukan di server-side.
- Komentar kode dan pesan commit menggunakan Bahasa Indonesia.
- Jangan menambah dependency besar; gunakan PhpWord dan ZipArchive yang sudah terpasang.
- Jangan commit file untracked pengguna: `Laporan Fa Detail (edit).xlsx`, `Laporan Fa(asli).xlsx`, `README_sso.md`.
- Fitur ini mengubah schema dan bersifat besar/berisiko: gunakan branch fitur terpisah dan Pull Request; jangan push langsung ke `main`.

## Review Focus

- ID RO/item dari request yang bukan milik periode/Ketua Tim aktif tidak boleh dibaca, diubah, dihapus, atau diekspor — diuji pada task repository/action dan Livewire.
- IKU dari Sasaran lain serta RO dari IKU lain harus ditolak meskipun ID valid — diuji pada task schema/action.
- Bukti `external_url` atau bukti tanpa file lokal tidak boleh membuat ekspor error — diuji pada task exporter.
- Penghapusan item harus menghapus file lokal terkait tanpa menghapus file milik item lain — diuji pada task evidence lifecycle.
- Data `performance_entries` lama tetap dapat dibaca/ekspor dan tidak ikut terhapus oleh migration — diuji pada task kompatibilitas.

---

### Task 1: Schema Master RO dan Unit RO-periode

**Files:**
- Create: `database/migrations/YYYY_MM_DD_000001_create_performance_outputs_table.php`
- Create: `database/migrations/YYYY_MM_DD_000002_create_performance_period_outputs_table.php`
- Create: `database/migrations/YYYY_MM_DD_000003_create_performance_output_entries_table.php`
- Create: `database/migrations/YYYY_MM_DD_000004_create_performance_output_entry_evidences_table.php`
- Create: `app/Domain/Performance/Models/PerformanceOutput.php`
- Create: `app/Domain/Performance/Models/PerformancePeriodOutput.php`
- Create: `app/Domain/Performance/Models/PerformanceOutputEntry.php`
- Create: `app/Domain/Performance/Models/PerformanceOutputEntryEvidence.php`
- Modify: `app/Domain/Performance/Models/PerformanceIndicator.php`
- Modify: `app/Domain/Performance/Models/PerformancePeriod.php`
- Test: `tests/Feature/PerformanceOutputStructureTest.php`

**Interfaces:**
- Produces `PerformanceOutput::indicator()`, `PerformanceOutput::periodOutputs()`, `PerformancePeriodOutput::period()`, `PerformancePeriodOutput::output()`, `PerformancePeriodOutput::pic()`, `PerformancePeriodOutput::entries()`, `PerformanceOutputEntry::periodOutput()`, and `PerformanceOutputEntry::evidences()`.
- `PerformanceOutput` fields: `performance_indicator_id`, `code`, `name`, `description`, `sort_order`, `is_active`.
- `PerformancePeriodOutput` fields: `performance_period_id`, `performance_output_id`, `pic_id`, `follow_up_deadline`, `sort_order`.
- `PerformanceOutputEntry` fields: `performance_period_output_id`, `type`, `content`, `sort_order`; `type` is validated against the five exact values.
- Evidence stores `performance_output_entry_id`, `file_id` nullable, `external_url` nullable, `title`, `description`, `sort_order`.

- [ ] **Step 1: Write failing tests** for valid indicator→RO relation, unique RO code within an IKU/year, one RO-period record with one active PIC and deadline, five allowed item types, and cascade boundaries.
- [ ] **Step 2: Run `php artisan test tests/Feature/PerformanceOutputStructureTest.php`** and confirm failure because models/tables do not exist.
- [ ] **Step 3: Implement migrations and models** with foreign keys, indexes, unique constraints, casts, and relationships. Keep `performance_entries` untouched.
- [ ] **Step 4: Run the focused test and `php artisan migrate:fresh --seed`**; confirm PASS and existing legacy tables remain present.
- [ ] **Step 5: Commit** `feat: tambah struktur kinerja berbasis ro`.

---

### Task 2: Master RO di Panel Admin

**Files:**
- Create: `app/Filament/Resources/PerformanceOutputResource.php`
- Create: `app/Filament/Resources/PerformanceOutputResource/Pages/ListPerformanceOutputs.php`
- Create: `app/Filament/Resources/PerformanceOutputResource/Pages/CreatePerformanceOutput.php`
- Create: `app/Filament/Resources/PerformanceOutputResource/Pages/EditPerformanceOutput.php`
- Modify: `app/Domain/Performance/Models/PerformanceIndicator.php`
- Test: `tests/Feature/PerformanceOutputAdminTest.php`

**Interfaces:**
- Resource model is `PerformanceOutput`.
- Form selects active `PerformanceIndicator` and shows Sasaran Strategis as context; fields are year-derived through the selected IKU, code RO, name, description, order, active.
- Resource visibility and create/update/delete actions require `kinerja.manage_master`.

- [ ] **Step 1: Add failing authorization and CRUD tests** for authorized master manager, unauthorized Ketua Tim/pegawai, and rejection of inactive/invalid indicator data.
- [ ] **Step 2: Run focused test and confirm failure.**
- [ ] **Step 3: Implement Filament resource and model validation** following existing `StrategicTargetResource`/`PerformanceIndicatorResource` style; prevent changing an RO's parent to an unrelated indicator when dependent period data exists.
- [ ] **Step 4: Run focused test and panel route smoke test**; confirm PASS.
- [ ] **Step 5: Commit** `feat: kelola master rincian output kinerja`.

---

### Task 3: Domain Action untuk Menyimpan RO dan Item

**Files:**
- Create: `app/Domain/Performance/Actions/SavePerformancePeriodOutputAction.php`
- Create: `app/Domain/Performance/Actions/SavePerformanceOutputEntryAction.php`
- Create: `app/Domain/Performance/Actions/DeletePerformanceOutputEntryAction.php`
- Create: `app/Domain/Performance/Support/PerformanceOutputEntryType.php`
- Test: `tests/Feature/PerformanceOutputActionTest.php`

**Interfaces:**
- `SavePerformancePeriodOutputAction::execute(array $data): PerformancePeriodOutput`, with `year`, `quarter`, `team_leader_id`, `team_id`, `performance_output_id`, `pic_id`, `follow_up_deadline`, and optional `sort_order`.
- `SavePerformanceOutputEntryAction::execute(PerformancePeriodOutput $periodOutput, string $type, string $content, array $evidenceFiles, ?int $userId = null): PerformanceOutputEntry`.
- `DeletePerformanceOutputEntryAction::execute(PerformanceOutputEntry $entry): void`.
- Actions re-query and validate all parent relations, enforce active employee PIC, and use `StoreFile` for local evidence.

- [ ] **Step 1: Write failing tests** for valid save, invalid indicator/RO relation, inactive/nonexistent PIC, empty content, all five item types, multiple evidence files, and cross-period/cross-team tampering.
- [ ] **Step 2: Run focused test and confirm failure.**
- [ ] **Step 3: Implement the enum/support constants and transactional actions**; delete local files only after confirming they belong to the item evidence.
- [ ] **Step 4: Run focused action test and regression `php artisan test tests/Feature/PerformanceModuleTest.php`.**
- [ ] **Step 5: Commit** `feat: tambah aksi pengisian item kinerja per ro`.

---

### Task 4: Kompatibilitas Data Kinerja Lama

**Files:**
- Create: `database/migrations/YYYY_MM_DD_000005_add_legacy_metadata_to_performance_entries_table.php` only if required by the chosen adapter.
- Create: `app/Domain/Performance/Support/LegacyPerformanceEntryAdapter.php`
- Modify: `app/Domain/Performance/Models/PerformanceEntry.php`
- Modify: `app/Domain/Performance/Actions/ExportPerformanceWordAction.php`
- Modify: `app/Domain/Performance/Actions/ExportPerformanceZipAction.php`
- Test: `tests/Feature/PerformanceLegacyCompatibilityTest.php`

**Interfaces:**
- Adapter exposes legacy entries as read-only display/export rows without inventing a false RO when no mapping exists.
- Legacy rows remain in `performance_entries`; no destructive seeder or migration is introduced.
- Exporter must skip missing local evidence safely and represent external links as attachment references.

- [ ] **Step 1: Write failing tests** that seed an old entry with a local file and an external-url evidence, then assert it remains queryable and export does not throw.
- [ ] **Step 2: Run focused test and confirm failure, especially for `file_id = null`.**
- [ ] **Step 3: Implement the minimal adapter/export guards**; do not rewrite old data automatically because source data has no explicit RO or previous-quarter field.
- [ ] **Step 4: Run focused compatibility and existing export tests.**
- [ ] **Step 5: Commit** `fix: pertahankan kompatibilitas data kinerja lama`.

---

### Task 5: Livewire Kinerja Berbasis RO

**Files:**
- Modify: `app/Livewire/Portal/Performance/PerformanceIndex.php`
- Modify: `resources/views/livewire/portal/performance/performance-index.blade.php`
- Modify: `routes/web.php` only if explicit Kinerja authorization is added.
- Test: `tests/Feature/PerformanceRoLivewireTest.php`

**Interfaces:**
- Preserve existing route/component name `PerformanceIndex`.
- Add dependent state for selected Sasaran, IKU, and RO; load only active RO for the selected IKU/year.
- Add RO-periode form with exactly one `formPicId`, one `formDeadline`, and five independently managed item lists.
- Item methods: `openItemForm`, `saveItem`, `openItemDetail`, `deleteItem`, `deleteItemEvidence`, `downloadItemEvidence` with parent authorization.
- UI presents each RO as a unit and each type as a separate list with tambah/edit/view/hapus/upload.
- RTL triwulan sebelumnya is manual only; no auto-copy control.

- [ ] **Step 1: Write failing Livewire tests** for dependent dropdown, RO display, one PIC validation, deadline, five item types, image upload, edit/view/delete, and cross-team access denial.
- [ ] **Step 2: Run focused test and confirm failure.**
- [ ] **Step 3: Implement component state/methods with server-side re-query and authorization**; retain read-only legacy display while the new flow is introduced.
- [ ] **Step 4: Implement the Blade UI** with accessible labels, validation errors, loading states, and scoped export buttons per RO/type.
- [ ] **Step 5: Run focused Livewire tests and `php artisan test`.**
- [ ] **Step 6: Commit** `feat: ubah alur kinerja menjadi per rincian output`.

---

### Task 6: Ekspor Word dan ZIP Per RO/Jenis Isian

**Files:**
- Create: `app/Domain/Performance/Actions/ExportPerformanceOutputWordAction.php`
- Create: `app/Domain/Performance/Actions/ExportPerformanceOutputZipAction.php`
- Modify: `app/Livewire/Portal/Performance/PerformanceIndex.php`
- Test: `tests/Feature/PerformanceOutputExportTest.php`

**Interfaces:**
- `ExportPerformanceOutputWordAction::execute(array $filters): string`, requiring `period_output_id` and `type`; optional filters must be validated against the authenticated scope by caller/action boundary.
- `ExportPerformanceOutputZipAction::execute(array $filters): string`, using the same scope and type.
- Word filename pattern: `Kinerja_{year}_TW{quarter}_{ro-code}_{type}.docx`.
- ZIP filename pattern: `Kinerja_{year}_TW{quarter}_{ro-code}_{type}.zip`.
- Word includes RO metadata, PIC, deadline, all selected-type rows in order, embedded image evidence where available, and non-image/external evidence references.
- ZIP includes the Word plus only evidence belonging to the selected RO/type.

- [ ] **Step 1: Write failing tests** for two rows in one type, exclusion of other types/ROs, image embedding path, non-image listing, external URL safety, filename metadata, and unauthorized period-output ID.
- [ ] **Step 2: Run focused test and confirm failure.**
- [ ] **Step 3: Implement scoped query/export actions** with cleanup in `finally`-equivalent paths and no assumptions that `file` exists.
- [ ] **Step 4: Wire per-RO/per-type download actions in Livewire and test response filenames.**
- [ ] **Step 5: Run exporter tests and full suite.**
- [ ] **Step 6: Commit** `feat: ekspor kinerja per ro dan jenis isian`.

---

### Task 7: Seeder, Dokumentasi Schema, dan Regresi Produksi

**Files:**
- Create or modify: `database/seeders/PerformanceOutputSeeder.php` only with non-destructive fixture/master data supplied by the project owner.
- Modify: `database/seeders/DatabaseSeeder.php` only after fixture behavior is safe and idempotent.
- Modify: `Schema.md`
- Modify: `architecture.md`
- Modify: `docs/superpowers/specs/2026-12-11-restrukturisasi-kinerja-ro-design.md` status to approved/implemented as appropriate.
- Test: `tests/Feature/PerformanceRegressionTest.php`

**Interfaces:**
- Seeder never deletes all 2026 targets/indicators/entries and does not assume an unavailable Excel file.
- Documentation describes new tables, relations, five types, one PIC/deadline per RO-period, manual previous-quarter input, and scoped export.

- [ ] **Step 1: Write failing regression tests** for idempotent seed behavior, no deletion of legacy entries, permissions (`manage_master` vs `manage_entries`), and full navigation.
- [ ] **Step 2: Run focused test and confirm failure.**
- [ ] **Step 3: Implement safe seed/documentation changes**; preserve user files and existing PRD additions.
- [ ] **Step 4: Run `php artisan test`, `php artisan view:cache`, and `npm run build`.**
- [ ] **Step 5: Review git diff/status**, verify no user untracked files are staged, and run security checks for authorization/file paths.
- [ ] **Step 6: Commit** `docs: dokumentasikan struktur kinerja berbasis ro`.

---

## Verification Checklist

- [ ] `php artisan test` passes, including old `PerformanceModuleTest`.
- [ ] `php artisan view:cache` passes.
- [ ] `npm run build` passes.
- [ ] Manual browser check: Sasaran → IKU → RO, one PIC, deadline, all five lists, image upload, edit/view/delete, and scoped Word/ZIP exports.
- [ ] Cross-user check: Ketua Tim cannot access another team's RO/item/evidence/export; Pimpinan can view according to `view_all`.
- [ ] `git diff --check` passes.
- [ ] No credentials, debug output, or user untracked files are committed.
- [ ] Because this is a schema-changing feature, publish a branch/PR; do not push directly to `main`.
