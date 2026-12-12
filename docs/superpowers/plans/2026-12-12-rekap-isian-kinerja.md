# Rekap Isian Kinerja Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menampilkan rekap satu baris per RO yang sudah memiliki isian dan menyediakan tombol Buka RO langsung dari rekap.

**Architecture:** Pertahankan filter dan query akses Kinerja yang sudah ada, lalu sediakan computed property rekap yang memakai dataset RO periode yang sama. Rekap menghitung jumlah lima jenis isian per RO, dikelompokkan di view per IKU, dan tombol navigasi mengisi filter Sasaran/IKU lalu mengirim event browser untuk scroll ke kartu RO.

**Tech Stack:** Laravel, Livewire, Eloquent, Blade, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-12-rekap-isian-kinerja-design.md`

## Global Constraints

- Satu baris rekap untuk setiap RO yang memiliki minimal satu isian.
- Hitungan seluruh jenis isian ditampilkan, termasuk angka 0.
- Rekap mengikuti Tahun, Triwulan, Ketua Tim, Sasaran Strategis, dan IKU; Sasaran/IKU bersifat penyaring opsional.
- Tombol Buka RO tidak mengubah data dan tidak melewati aturan akses.
- Tidak menambah dependency atau mengubah skema database.

## Review Focus

- RO tanpa isian tidak muncul di rekap.
- Hitungan jenis isian tetap benar saat salah satu jenis bernilai 0.
- Rekap menghormati filter Ketua Tim dan akses PIC lintas Ketua Tim.
- Tombol Buka RO menyetel filter yang tepat dan target scroll memiliki ID stabil.

---

### Task 1: Dataset dan agregasi rekap pada komponen Kinerja

**Files:**
- Modify: `app/Livewire/Portal/Performance/PerformanceIndex.php`
- Test: `tests/Feature/PerformanceRoLivewireTest.php`

**Interfaces:**
- Consumes: computed property `periodOutputs`, `PerformanceOutputEntryType::labels()`.
- Produces: computed property `filledOutputRecap`, method `openRecapRo(int $periodOutputId): void`, browser event `scroll-to-performance-output`.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan test yang membuat satu RO dengan tiga kegiatan dan satu kendala, lalu pastikan `filledOutputRecap` hanya memuat RO tersebut dengan counts `activity=3`, `obstacle=1`, jenis lain `0`. Buat RO kedua tanpa isian dan pastikan tidak masuk. Panggil `openRecapRo()` dan pastikan `strategicTargetId`, `performanceIndicatorId` tersetel benar serta event `scroll-to-performance-output` dikirim.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/PerformanceRoLivewireTest.php --filter="recap|rekap"`
Expected: FAIL karena property/method rekap belum tersedia.

- [ ] **Step 3: Implementasi minimal**

Di `PerformanceIndex`:

1. Tambahkan `getFilledOutputRecapProperty()` yang mengambil `periodOutputs`, menyaring `entries->isNotEmpty()`, lalu menghasilkan item berisi `period_output_id`, `target_id`, `indicator_id`, `indicator_code`, `indicator_name`, `output_code`, `output_name`, `pic_name`, dan `counts` keyed by entry type.
2. Tambahkan `openRecapRo(int $periodOutputId)` yang memakai `findAccessiblePeriodOutput()`, menyetel `strategicTargetId` dari relasi output/indicator, menyetel `performanceIndicatorId`, lalu dispatch browser event `scroll-to-performance-output` dengan `id` `performance-output-{id}`.
3. Pastikan computed property tidak menampilkan RO yang tidak terjangkau oleh query `periodOutputs`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Feature/PerformanceRoLivewireTest.php --filter="recap|rekap"`
Expected: PASS.

- [ ] **Step 5: Verifikasi dan commit**

Run: `php artisan test tests/Feature/PerformanceRoLivewireTest.php`, Pint pada file yang berubah, dan `git diff --check`.
Expected: semua test lulus dan tidak ada diff whitespace.

---

### Task 2: UI rekap dan navigasi scroll

**Files:**
- Modify: `resources/views/livewire/portal/performance/performance-index.blade.php`
- Test: `tests/Feature/PerformanceRoLivewireTest.php`

**Interfaces:**
- Consumes: `filledOutputRecap`, `openRecapRo()`, event `scroll-to-performance-output`.
- Produces: section `Rekap Isian Terisi`, satu baris per RO, tombol `Buka RO`, anchor `performance-output-{id}`.

- [ ] **Step 1: Tulis/update test view yang gagal**

Tambahkan assertion Livewire setelah data berisi: `assertSee('Rekap Isian Terisi')`, `assertSee('Buka RO')`, `assertSee('Kegiatan')`, `assertSee('Kendala')`, dan pastikan RO kosong tidak muncul dalam bagian rekap.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/PerformanceRoLivewireTest.php --filter="rekap"`
Expected: FAIL karena section rekap belum ada.

- [ ] **Step 3: Implementasi UI**

Tambahkan section setelah section Kinerja Berbasis RO:
- Header `Rekap Isian Terisi` dengan tahun/triwulan.
- Kelompokkan item berdasarkan IKU menggunakan `groupBy('indicator_id')`.
- Tampilkan baris RO dengan kode/nama, PIC, jumlah setiap jenis isian, dan tombol `wire:click="openRecapRo(...)"`.
- Tambahkan `id="performance-output-{{ $periodOutput->id }}"` pada kartu RO.
- Daftarkan listener Alpine/JavaScript untuk event `scroll-to-performance-output`, memakai `document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })`.
- Saat rekap kosong, tampilkan pesan bahwa belum ada isian pada filter aktif.

- [ ] **Step 4: Jalankan test dan build**

Run: `php artisan test tests/Feature/PerformanceRoLivewireTest.php`, `npm run build`.
Expected: test dan build lulus.

- [ ] **Step 5: Verifikasi penuh dan commit**

Run: `php artisan test`, Pint pada file berubah, `git diff --check`.
Expected: semua test lulus.

```bash
git add app/Livewire/Portal/Performance/PerformanceIndex.php resources/views/livewire/portal/performance/performance-index.blade.php tests/Feature/PerformanceRoLivewireTest.php PRD.md docs/superpowers/specs/2026-12-12-rekap-isian-kinerja-design.md docs/superpowers/plans/2026-12-12-rekap-isian-kinerja.md
git commit -m "feat: tambahkan rekap isian kinerja per RO"
```
