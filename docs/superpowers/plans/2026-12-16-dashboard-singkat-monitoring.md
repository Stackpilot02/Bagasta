# Dashboard Singkat Monitoring per Item — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Halaman `/monitoring?item=<slug>` (tujuan **Lihat semua** pada kartu monitoring) menampilkan tab **Ringkasan** default berisi KPI singkat, progress bar, pegawai dengan capaian terbanyak (Top 5), dan pegawai dengan capaian terendah (Bottom 5), dengan tab **Detail Pegawai** untuk tabel dan aksi yang ada.

**Architecture:** `MonitoringIndex` mendapat properti `viewMode` (`summary`/`detail`) dan properti terhitung `dashboardData` yang menghitung KPI serta ranking dari `MonitoringProgressService::rows()/summary()` tanpa filter tim/cari. View `monitoring-index.blade.php` menampilkan blok Ringkasan atau Detail sesuai `viewMode`; logika verifikasi/koreksi/tambah entri/pengelolaan item tidak berubah.

**Tech Stack:** Laravel 13, Livewire 4.4, PHPUnit 12.5, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-16-dashboard-singkat-monitoring-design.md`

## Global Constraints

- Tanpa route baru, tanpa skema database, tanpa library/grafik baru (cukup kartu dan bar CSS).
- Default `viewMode = 'summary'`; **Detail Pegawai** memuat semua tampilan dan aksi lama (filter, tabel, pending submissions, Tambah entri, Koreksi, Kelola Item).
- Ranking dashboard memakai seluruh pegawai aktif tanpa filter tim/cari; filter tim/cari tetap hanya di tab Detail.
- Satuan nilai adaptif: item angka memakai `unit_label` (mis. JP), item dokumen memakai `dokumen`.
- Komentar, pesan commit, dan dokumentasi Bahasa Indonesia.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file PHP yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Tab Ringkasan default tampil saat `/monitoring?item=<slug>` dibuka; tabel/aksi tidak tampil sampai pindah ke Detail → test Task 1.
- Item angka menampilkan KPI total/rata-rata JP, pending, serta Top 5 & Bottom 5 terurut nilai JP → test Task 1.
- Item dokumen memakai satuan `dokumen` dan ranking jumlah dokumen → test Task 1.
- Tab Detail menampilkan kembali filter, tabel pegawai, pending submissions, dan aksi Tambah entri/Koreksi/Kelola Item → test Task 1 + test lama disesuaikan.
- Tidak ada query/side-effect berubah pada verifikasi, koreksi, entri, atau pengelolaan item → test monitoring lama tetap lulus.

---

### Task 1: Data dashboard, tab Ringkasan/Detail, dan tampilan

**Files:**
- Modify: `app/Livewire/Portal/Monitoring/MonitoringIndex.php`
- Modify: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`
- Test: `tests/Feature/MonitoringDashboardSummaryTest.php` (baru)
- Test: sesuaikan `tests/Feature/MonitoringDetailTest.php`, `tests/Feature/MonitoringJpTest.php`, `tests/Feature/MonitoringItemManagementTest.php` bila perlu `showDetail`.

**Interfaces:**
- Consumes: `MonitoringProgressService::rows(MonitoringItem $item, int $year, ?int $month, ?int $teamId = null, string $search = ''): Collection`, `summary(...)`, `MonitoringItem::isNumeric()`, `formattedTarget()`, `unit_label`, dan `MonitoringIndex::$pendingSubmissions` (sudah ada).
- Produces:
  - `MonitoringIndex::$viewMode` (`string`, default `'summary'`).
  - `MonitoringIndex::showSummary(): void`, `showDetail(): void`.
  - `MonitoringIndex::getDashboardDataProperty(): array` dengan kunci: `summary` (`total`, `done`, `percentage`), `remaining` (int), `total_value` (float), `average_value` (float), `pending_count` (int), `pending_value` (float), `top` dan `bottom` (Collection baris dari service, masing-masing maks. 5, tiap baris punya `employee`, `value`, `done`, `pending_value`).

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/MonitoringDashboardSummaryTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'pemantau_dashboard']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);
    }

    private function employee(string $name, string $nip): Employee
    {
        return Employee::create([
            'nip' => $nip, 'name' => $name, 'employment_status' => 'PNS', 'is_active' => true,
        ]);
    }

    public function test_ringkasan_jp_menampilkan_kpi_dan_top_bottom_pegawai(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $a = $this->employee('Andi', '199001012020011001');
        $b = $this->employee('Budi', '199001012020011002');
        $c = $this->employee('Citra', '199001012020011003');

        foreach ([[$a, 52], [$b, 8], [$c, 0]] as [$employee, $value]) {
            if ($value > 0) {
                MonitoringEntry::create([
                    'monitoring_item_id' => $item->id, 'employee_id' => $employee->id,
                    'period_year' => 2026, 'period_month' => null,
                    'title' => 'Kegiatan '.$employee->name, 'value' => $value, 'source' => 'manual',
                ]);
            }
        }

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->assertSet('viewMode', 'summary')
            ->assertSee('Ringkasan')
            ->assertSee('Detail Pegawai')
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSee('Pegawai dengan Capaian Terendah')
            ->assertSee('Total JP Terkumpul')
            ->assertSee('60 JP')
            ->assertSee('20 JP')
            ->assertSeeInOrder(['Andi', '52 JP', 'Budi', '8 JP'])
            ->assertSee('Citra')
            ->assertDontSee('Tambah entri');

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->call('showDetail')
            ->assertSee('Tambah entri')
            ->assertSee('Cari pegawai');
    }

    public function test_ringkasan_item_dokumen_memakai_satuan_dokumen(): void
    {
        Storage::fake('local');
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id,
            'is_active' => true,
        ]);
        $employee = $this->employee('Dewi', '199001012020011009');
        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Januari',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 1,
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026, 'month' => 1])
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSee('Dewi')
            ->assertSee('1 dokumen')
            ->assertDontSee('Nilai / Entri');
    }

    public function test_halaman_lihat_semua_default_ke_ringkasan_item_terpilih(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->get(route('monitoring.index', ['item' => $item->slug]))
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSeeHtml('<h2 class="text-sm font-semibold text-ink-900">JP Tahunan</h2>');
    }
}
```

Catatan: sesuaikan nilai teks yang ditampilkan view (`60 JP`, `20 JP`, `1 dokumen`, label Top/Bottom) dengan format yang Anda implementasikan; nilai di atas adalah kontrak yang harus dipenuhi.

Sesuaikan test lama yang menguji tabel/aksi di `MonitoringIndex` agar `->call('showDetail')` sebelum assertion tabel; test yang hanya memanggil aksi (`deleteEntry`, `openEntry`, dll.) tetap bisa tanpa switch kecuali assertion/komponen membutuhkan elemen UI.

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter="MonitoringDashboardSummaryTest"`
Expected: FAIL (properti `viewMode`/`showDetail` belum ada dan ringkasan belum dirender).

- [ ] **Step 3: Implementasikan state tab dan `dashboardData` di `MonitoringIndex`**

Tambahkan properti dan method:

```php
public string $viewMode = 'summary';

public function showSummary(): void
{
    $this->viewMode = 'summary';
}

public function showDetail(): void
{
    $this->viewMode = 'detail';
}
```

Tambahkan properti terhitung:

```php
/**
 * Data dashboard ringkasan per item: KPI dan ranking pegawai (tanpa filter tim/cari).
 *
 * @return array{summary: array{total: int, done: int, percentage: float}, remaining: int, total_value: float, average_value: float, pending_count: int, pending_value: float, top: \Illuminate\Support\Collection, bottom: \Illuminate\Support\Collection}
 */
public function getDashboardDataProperty(): array
{
    $item = $this->selectedItem;

    if (! $item) {
        return [
            'summary' => ['total' => 0, 'done' => 0, 'percentage' => 0.0],
            'remaining' => 0, 'total_value' => 0.0, 'average_value' => 0.0,
            'pending_count' => 0, 'pending_value' => 0.0, 'top' => collect(), 'bottom' => collect(),
        ];
    }

    $service = app(MonitoringProgressService::class);
    $month = $this->monthForItem();
    $summary = $service->summary($item, $this->year, $month);
    $rows = $service->rows($item, $this->year, $month);
    $totalValue = (float) $rows->sum(fn ($row) => (float) $row['value']);
    $averageValue = $summary['total'] > 0 ? round($totalValue / $summary['total'], 2) : 0.0;

    $compare = function (array $left, array $right): int {
        return ((float) $right['value'] <=> (float) $left['value'])
            ?: strcmp($left['employee']->name, $right['employee']->name);
    };
    $descending = $rows->sort($compare)->values();
    $ascending = $rows->sort(fn ($left, $right) => $compare($right, $left))->values();

    $pending = $item->isNumeric() ? $this->pendingSubmissions : collect();

    return [
        'summary' => $summary,
        'remaining' => max(0, $summary['total'] - $summary['done']),
        'total_value' => $totalValue,
        'average_value' => $averageValue,
        'pending_count' => $pending->count(),
        'pending_value' => (float) $pending->sum('value'),
        'top' => $descending->take(5),
        'bottom' => $ascending->take(5),
    ];
}
```

Catatan: `$rows->sort($compare)` memakai Collection::sort dengan callback pembanding; jika tipe Collection Livewire berbeda, gunakan `$rows->all()` + `usort` lalu `collect(...)`. Pastikan `$this->selectedItem` dan `$this->monthForItem()` mengikuti periode terpilih.

- [ ] **Step 4: Tambah tampilan tab Ringkasan/Detail di view**

Di `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`:
- Bungkus bagian tabel usulan pending (`@if($this->selectedItem?->isNumeric() && $this->pendingSubmissions->isNotEmpty())`) dengan syarat tambahan `$viewMode === 'detail'`.
- Di dalam section item (`@else` setelah empty state), setelah header item dan sebelum blok filter (`Tim`/`Cari pegawai`), tambahkan tab switch:

```blade
<div class="flex items-center gap-1.5 border-b border-border-200 px-5 py-3 lg:px-6" role="tablist" aria-label="Tampilan monitoring">
  <button type="button" role="tab" aria-selected="{{ $viewMode === 'summary' ? 'true' : 'false' }}" wire:click="showSummary"
          class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'summary' ? 'bg-bps-blue-50 text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-surface-50' }}">
    Ringkasan
  </button>
  <button type="button" role="tab" aria-selected="{{ $viewMode === 'detail' ? 'true' : 'false' }}" wire:click="showDetail"
          class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'detail' ? 'bg-bps-blue-50 text-bps-blue-700 ring-1 ring-bps-blue-500/20' : 'text-ink-600 hover:bg-surface-50' }}">
    Detail Pegawai
  </button>
</div>
```

- Bungkus blok filter + tabel pegawai dengan `@if($viewMode === 'detail') ... @else ... @endif`, dan isi cabang `@else` dengan dashboard ringkasan:
  - `@php($dash = $this->dashboardData)`
  - Grid KPI 4 kartu (`sm:grid-cols-2 xl:grid-cols-4`):
    - **Sudah Mengumpulkan**: `{{ $dash['summary']['done'] }}/{{ $dash['summary']['total'] }}` + `{{ $dash['summary']['percentage'] }}%`
    - **Belum Mengumpulkan**: `{{ $dash['remaining'] }} pegawai`
    - Item angka: **Menunggu Verifikasi**: `{{ $dash['pending_count'] }} usulan` + `{{ (float) $dash['pending_value'] }} {{ unit }}`; item dokumen: **Target per Pegawai**: `{{ $selectedItem->formattedTarget() }}`
    - **Capaian**: item angka label `Total JP Terkumpul` / `Total {{ $item->unit_label ?: 'Nilai' }} Terkumpul` dengan nilai `{{ rtrim(rtrim(number_format($dash['total_value'], 2, ',', '.'), '0'), ',') }} {{ $unit }}` dan `Rata-rata {{ ... }} per pegawai`; item dokumen `Total Dokumen` / `Rata-rata dokumen per pegawai`.
  - Progress bar capaian keseluruhan (pakai `$dash['summary']['percentage']`).
  - Dua kartu sejajar (`grid gap-4 lg:grid-cols-2`):
    - **Pegawai dengan Capaian Terbanyak** (`$dash['top']`): daftar tiap baris: nama, tim, nilai (`unit` atau `dokumen`), badge Sudah/Belum, bar kecil `min(100, value/target*100)%`.
    - **Pegawai dengan Capaian Terendah** (`$dash['bottom']`): format sama.
    - Empty state "Belum ada pegawai" bila koleksi kosong.
- Modal dan tombol Kelola Item di header tetap tampil di kedua mode.

- [ ] **Step 5: Jalankan test Task 1 dan seluruh test monitoring**

Run: `php artisan test --filter="MonitoringDashboardSummaryTest|MonitoringDetailTest|MonitoringDashboardTest|MonitoringJpTest|MonitoringDocumentJpTest|MonitoringItemManagementTest|MonitoringProgressServiceTest"`
Expected: PASS (setelah test lama yang membutuhkan tabel ditambah `showDetail`).

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Monitoring/MonitoringIndex.php resources/views/livewire/portal/monitoring/monitoring-index.blade.php tests/Feature/MonitoringDashboardSummaryTest.php tests/Feature/MonitoringDetailTest.php tests/Feature/MonitoringJpTest.php tests/Feature/MonitoringItemManagementTest.php
git commit -m "feat: tambah dashboard ringkasan pada halaman monitoring per item"
```

---

### Task 2: Regresi, dokumentasi PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambah bagian 9.24 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Livewire/Portal/Monitoring/MonitoringIndex.php tests/Feature/MonitoringDashboardSummaryTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah `### 9.24 Dashboard Ringkasan Monitoring per Item (Aditif — Desember 2026)`: halaman `/monitoring?item=<slug>` (tujuan Lihat semua) punya tab **Ringkasan** (default) berisi KPI Sudah/Belum, Menunggu Verifikasi (item angka) atau Target per Pegawai (item dokumen), Capaian total & rata-rata, progress bar, serta daftar Pegawai dengan Capaian Terbanyak (Top 5) dan Capaian Terendah (Bottom 5) berdasarkan nilai periode terpilih; tab **Detail Pegawai** memuat filter, tabel, verifikasi, koreksi, tambah entri, dan kelola item seperti sebelumnya; satuan mengikuti `unit_label` atau `dokumen`; tanpa route/skema/library baru.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-dashboard-singkat-monitoring-design.md docs/superpowers/plans/2026-12-16-dashboard-singkat-monitoring.md
git commit -m "docs: catat dashboard ringkasan monitoring per item"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
