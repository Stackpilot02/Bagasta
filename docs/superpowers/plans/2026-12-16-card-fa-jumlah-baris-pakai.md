# Card Keuangan dari Jumlah Baris FA Detail (Pakai) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Card **Pagu Setelah Revisi**, **Realisasi**, dan **Sisa Anggaran** (serta persentase dan keterangan lock/periode) dihitung dari penjumlahan baris FA detail yang dicentang **Pakai** pada snapshot published aktif, bukan dari total tersimpan; pratinjau FA menampilkan ringkasan jumlah baris Pakai untuk dicocokkan.

**Architecture:** Perubahan terpusat di `FaSummaryService::applyToSummary()` (dipakai `FinanceDashboard` dan `DashboardExecutive`), ditambah properti terhitung `includedTotals` di `FaImportManager` dan strip ringkasan di view pratinjau `fa-import-manager.blade.php`. Tanpa perubahan skema database, route, atau dependency.

**Tech Stack:** PHP 8.3, Laravel 13, Livewire 4.4, PHPUnit 12.5, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-16-card-fa-jumlah-baris-pakai-design.md`

## Global Constraints

- Komentar kode, pesan commit, dan dokumentasi memakai Bahasa Indonesia.
- Tanpa perubahan skema database, route, UI dashboard (tampilan card tetap), logika ekstraksi, atau grafik.
- Card memakai baris `is_included = true`; baris yang tidak dicentang tidak dijumlahkan.
- `total_persentase` card = `round(total_realisasi / total_pagu * 100, 2)` bila `total_pagu > 0`, selain itu `0.0`.
- Bila snapshot tidak punya baris aktif, `FaSummaryService` memakai `$import->totals()` (fallback perilaku lama).
- Input **Total** tersimpan di pratinjau FA tetap seperti sekarang (tidak dihapus/diubah).
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Card memakai jumlah baris aktif, bukan total tersimpan snapshot → test `test_kpi_memakai_snapshot_aktif` diperbarui ke angka jumlah baris fixture (pagu 14.424.032.000; realisasi 13.814.074.236; sisa 606.367.764).
- Baris yang di-uncheck tidak dijumlahkan → test `test_kpi_mengabaikan_baris_tanpa_pakai` di Task 1.
- Persentase konsisten dengan rasio realisasi/pagu → assertion `realization_percentage` dan `95,77%` di test Task 1–2.
- Snapshot tanpa baris aktif tidak menampilkan card nol → test `test_kpi_fallback_ke_total_tersimpan_bila_tidak_ada_baris_aktif` di Task 1.
- Dashboard eksekutif ikut memakai aturan yang sama → `DashboardExecutiveTest` diperbarui di Task 1.
- Ringkasan pratinjau berubah saat checkbox `Pakai` diubah → test `test_pratinjau_menampilkan_jumlah_baris_pakai` di Task 2.

---

### Task 1: Card dashboard dari penjumlahan baris Pakai

**Files:**
- Modify: `app/Domain/Finance/Services/FaSummaryService.php` (`applyToSummary()`, baris 9–24)
- Test: `tests/Feature/FaImportTest.php` (`test_kpi_memakai_snapshot_aktif` di sekitar baris 441–453; test baru setelahnya)
- Test: `tests/Feature/DashboardExecutiveTest.php` (baris 125–131)

**Interfaces:**
- Consumes: `BudgetFaImport::activeForYear(int $year)` dengan relasi `rows` (`is_included`, `pagu_revisi`, `lock_pagu`, `realisasi_periode_lalu`, `realisasi_periode_ini`, `realisasi_kumulatif`, `sisa`) dan `totals()` (sudah ada).
- Produces: `FaSummaryService::applyToSummary(array $summary, BudgetFaImport $import): array` — kunci array hasil tetap sama (`current_ceiling`, `total_realizations`, `remaining_budget`, `realization_percentage`, `latest_revision_number`, `fa_period_label`, `fa_lock`, `fa_realisasi_lalu`, `fa_realisasi_ini`).

- [ ] **Step 1: Tulis test yang gagal untuk card dari jumlah baris**

Perbarui `test_kpi_memakai_snapshot_aktif` di `FaImportTest.php` menjadi:

```php
public function test_kpi_memakai_snapshot_aktif(): void
{
    $viewer = $this->userWith('keuangan.view');
    BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
    $this->publishedImport();

    Livewire::actingAs($viewer)
        ->test(FinanceDashboard::class)
        ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 14424032000.0
            && $summary['total_realizations'] === 13814074236.0
            && $summary['remaining_budget'] === 606367764.0
            && $summary['realization_percentage'] === 95.77
            && $summary['fa_period_label'] === 'Desember 2026'
            && $summary['fa_lock'] === 3590000.0
            && $summary['fa_realisasi_lalu'] === 13704170622.0
            && $summary['fa_realisasi_ini'] === 109903614.0
            && $summary['latest_revision_number'] === null);
}
```

Tambahkan dua test baru setelahnya:

```php
public function test_kpi_mengabaikan_baris_tanpa_pakai(): void
{
    $viewer = $this->userWith('keuangan.view');
    BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
    $import = $this->publishedImport();
    $import->rows()->where('code', 'GG.2897')->update(['is_included' => false]);

    Livewire::actingAs($viewer)
        ->test(FinanceDashboard::class)
        ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 14422012000.0
            && $summary['total_realizations'] === 13812718236.0
            && $summary['remaining_budget'] === 605703764.0
            && $summary['realization_percentage'] === 95.78);
}

public function test_kpi_fallback_ke_total_tersimpan_bila_tidak_ada_baris_aktif(): void
{
    $viewer = $this->userWith('keuangan.view');
    BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
    $import = $this->publishedImport();
    $import->rows()->update(['is_included' => false]);

    Livewire::actingAs($viewer)
        ->test(FinanceDashboard::class)
        ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 8521801000.0
            && $summary['total_realizations'] === 8091567127.0
            && $summary['remaining_budget'] === 428438873.0
            && $summary['realization_percentage'] === 94.95);
}
```

Perbarui juga `DashboardExecutiveTest.php` baris 130–131:

```php
->assertViewHas('budgetSummary', fn ($summary) => $summary['current_ceiling'] === 14424032000.0
    && $summary['total_realizations'] === 13814074236.0);
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter="test_kpi_memakai_snapshot_aktif|test_kpi_mengabaikan_baris_tanpa_pakai|test_kpi_fallback_ke_total_tersimpan_bila_tidak_ada_baris_aktif"`
Expected: ketiga test FAIL karena `FaSummaryService` masih memakai `$import->totals()` (nilai 8521801000 dan seterusnya), bukan angka penjumlahan baris.

- [ ] **Step 3: Implementasikan perhitungan di `FaSummaryService::applyToSummary()`**

Ganti pengambilan `$totals = $import->totals();` dengan:

```php
$rows = $import->rows->where('is_included', true);

if ($rows->isEmpty()) {
    // Snapshot lama tanpa baris aktif tetap memakai total tersimpan agar card tidak kosong.
    $totals = $import->totals();
} else {
    $pagu = (float) $rows->sum('pagu_revisi');
    $realisasi = (float) $rows->sum('realisasi_kumulatif');

    $totals = [
        'total_pagu' => $pagu,
        'total_realisasi' => $realisasi,
        'total_sisa' => (float) $rows->sum('sisa'),
        'total_persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 2) : 0.0,
        'total_lock' => (float) $rows->sum('lock_pagu'),
        'total_realisasi_lalu' => (float) $rows->sum('realisasi_periode_lalu'),
        'total_realisasi_ini' => (float) $rows->sum('realisasi_periode_ini'),
    ];
}
```

Pemetaan `array_merge($summary, [...])` yang ada tidak berubah.

- [ ] **Step 4: Jalankan test Task 1 dan pastikan lulus**

Run: `php artisan test --filter="test_kpi_memakai_snapshot_aktif|test_kpi_mengabaikan_baris_tanpa_pakai|test_kpi_fallback_ke_total_tersimpan_bila_tidak_ada_baris_aktif|DashboardExecutiveTest|FaImportTest"`
Expected: PASS. Bila assertion persentase pada `test_kpi_mengabaikan_baris_tanpa_pakai` berbeda pembulatan, hitung ulang `round(13812718236 / 14422012000 * 100, 2)` dan sesuaikan test, bukan kode.

- [ ] **Step 5: Commit**

```bash
git add app/Domain/Finance/Services/FaSummaryService.php tests/Feature/FaImportTest.php tests/Feature/DashboardExecutiveTest.php
git commit -m "feat: hitung card keuangan dari jumlah baris FA yang dipakai"
```

---

### Task 2: Ringkasan jumlah baris Pakai di pratinjau FA

**Files:**
- Modify: `app/Livewire/Portal/Finance/FaImportManager.php` (tambah properti terhitung setelah `loadImport()`)
- Modify: `resources/views/livewire/portal/finance/fa-import-manager.blade.php` (di dalam `@if ($currentImportId)`, setelah div header pratinjau sekitar baris 40)
- Test: `tests/Feature/FaImportTest.php`

**Interfaces:**
- Consumes: `$this->rows` pada `FaImportManager` (array baris dengan `is_included`, `pagu_revisi`, `realisasi_kumulatif`, `sisa`), dari Task 1 tidak ada ketergantungan langsung.
- Produces: `FaImportManager::getIncludedTotalsProperty(): array` dengan kunci `pagu`, `realisasi`, `sisa`, `persentase` (float), dipakai di view pratinjau.

- [ ] **Step 1: Tulis test yang gagal untuk ringkasan pratinjau**

Tambahkan di `FaImportTest.php`:

```php
public function test_pratinjau_menampilkan_jumlah_baris_pakai(): void
{
    $admin = $this->userWith('keuangan.manage');

    $component = Livewire::actingAs($admin)
        ->test(FaImportManager::class, ['year' => 2026])
        ->set('faUpload', $this->upload())
        ->call('importFile')
        ->assertSee('Jumlah baris Pakai')
        ->assertSee('14.424.032.000')
        ->assertSee('13.814.074.236')
        ->assertSee('606.367.764')
        ->assertSee('95,77%');

    $component->set('rows.0.is_included', false)
        ->assertSee('9.210.894.000')
        ->assertSee('8.772.376.216')
        ->assertSee('436.722.784');
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=test_pratinjau_menampilkan_jumlah_baris_pakai`
Expected: FAIL karena teks "Jumlah baris Pakai" belum ada di view.

- [ ] **Step 3: Tambah properti terhitung `getIncludedTotalsProperty()` di `FaImportManager`**

```php
/**
 * Jumlah baris yang dicentang Pakai; angka ini yang dipakai card dashboard.
 *
 * @return array{pagu: float, realisasi: float, sisa: float, persentase: float}
 */
public function getIncludedTotalsProperty(): array
{
    $rows = collect($this->rows)->filter(fn ($row) => filter_var($row['is_included'] ?? false, FILTER_VALIDATE_BOOLEAN));
    $pagu = (float) $rows->sum(fn ($row) => (float) ($row['pagu_revisi'] ?? 0));
    $realisasi = (float) $rows->sum(fn ($row) => (float) ($row['realisasi_kumulatif'] ?? 0));

    return [
        'pagu' => $pagu,
        'realisasi' => $realisasi,
        'sisa' => (float) $rows->sum(fn ($row) => (float) ($row['sisa'] ?? 0)),
        'persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 2) : 0.0,
    ];
}
```

- [ ] **Step 4: Tampilkan strip ringkasan di view pratinjau dan buat checkbox live**

Di `fa-import-manager.blade.php`, di dalam `@if ($currentImportId)` setelah div judul pratinjau (`mb-4 flex flex-wrap ...`) dan sebelum grid input totals, tambahkan:

```blade
@php($includedTotals = $this->includedTotals)
<div class="mb-4 rounded-xl border border-bps-green-500/20 bg-bps-green-50/30 p-3">
  <p class="text-xs font-semibold text-ink-700">Jumlah baris Pakai <span class="font-normal text-ink-500">— angka ini yang dipakai card dashboard</span></p>
  <div class="mt-2 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
    <div>
      <span class="text-ink-500">Pagu</span>
      <div data-testid="included-pagu" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['pagu'], 0, ',', '.') }}</div>
    </div>
    <div>
      <span class="text-ink-500">Realisasi</span>
      <div data-testid="included-realisasi" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['realisasi'], 0, ',', '.') }}</div>
    </div>
    <div>
      <span class="text-ink-500">Sisa</span>
      <div data-testid="included-sisa" class="font-mono font-semibold text-ink-900">Rp {{ number_format($includedTotals['sisa'], 0, ',', '.') }}</div>
    </div>
    <div>
      <span class="text-ink-500">Persentase</span>
      <div data-testid="included-persentase" class="font-mono font-semibold text-ink-900">{{ number_format($includedTotals['persentase'], 2, ',', '.') }}%</div>
    </div>
  </div>
</div>
```

Ubah checkbox `Pakai` agar ringkasan langsung berubah saat diklik:

```blade
<td class="px-2 py-2"><input type="checkbox" wire:model.live="rows.{{ $index }}.is_included" @if (! $editable) disabled @endif /></td>
```

- [ ] **Step 5: Jalankan test Task 2 dan pastikan lulus**

Run: `php artisan test --filter=test_pratinjau_menampilkan_jumlah_baris_pakai`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Finance/FaImportManager.php resources/views/livewire/portal/finance/fa-import-manager.blade.php tests/Feature/FaImportTest.php
git commit -m "feat: tampilkan ringkasan jumlah baris Pakai di pratinjau FA"
```

---

### Task 3: Regresi, dokumentasi PRD, dan build

**Files:**
- Modify: `PRD.md` (tambah bagian 9.18 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1 dan Task 2.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Domain/Finance/Services/FaSummaryService.php app/Livewire/Portal/Finance/FaImportManager.php tests/Feature/FaImportTest.php tests/Feature/DashboardExecutiveTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah bagian `### 9.18 Card Keuangan dari Jumlah Baris FA Detail yang Dicentang Pakai (Aditif — Desember 2026)` yang menjelaskan: card Pagu Setelah Revisi/Realisasi/Sisa/persentase memakai penjumlahan baris `is_included` snapshot published aktif; baris tidak dicentang diabaikan; persentase dari realisasi/pagu; fallback total tersimpan bila tidak ada baris aktif; pratinjau FA menampilkan ringkasan Jumlah baris Pakai; input Total tersimpan dan grafik tidak berubah; tanpa perubahan skema/route/library.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-card-fa-jumlah-baris-pakai-design.md docs/superpowers/plans/2026-12-16-card-fa-jumlah-baris-pakai.md
git commit -m "docs: catat card keuangan dari jumlah baris FA detail"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
