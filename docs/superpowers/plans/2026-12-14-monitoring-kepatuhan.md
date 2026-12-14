# Monitoring Kepatuhan BAGASTA — Rencana Implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan monitoring kepatuhan yang dapat dikonfigurasi—kartu di Dashboard dan halaman detail `/monitoring`—untuk kewajiban berbasis dokumen (SKP, SPT, Absensi) dan berbasis angka (JP tahunan).

**Architecture:** Domain baru `App\Domain\Monitoring` (model + layanan progres + action verifikasi). Dua komponen Livewire: `MonitoringCards` (kartu Dashboard + modal pengajuan JP) dan `MonitoringIndex` (halaman detail, koreksi, verifikasi, kelola item). Dokumen folder diberi tag `employee_id` + periode lewat `ModuleFolderManager` yang sudah ada.

**Tech Stack:** PHP 8.3, Laravel 13, Livewire 4.4, Spatie Permission 8, Tailwind 4, PHPUnit 12.5. Tanpa dependency baru.

**Spec:** `docs/superpowers/specs/2026-12-14-monitoring-kepatuhan-design.md`

## Global Constraints

- Semua teks antarmuka, komentar kode, dan pesan commit memakai **Bahasa Indonesia**.
- Kerja di branch `feat/monitoring-kepatuhan`; **jangan push ke `main`**. Akhiri dengan PR dan tunggu review.
- Jangan menambah dependency Composer/npm.
- Zona waktu periode: `Asia/Jakarta`. `APP_LOCALE=id`.
- Semua aksi Livewire yang mengubah data wajib memeriksa izin di server (`monitoring.view` / `monitoring.manage`), bukan hanya menyembunyikan tombol.
- Status string disimpan sebagai `string(20)` dengan konstanta model (bukan `enum` DB) agar portabel MySQL/SQLite.
- `period_month` bertipe nullable: `null` berarti periode tahunan; bulanan wajib 1–12.
- Uji memakai `RefreshDatabase`; jalankan test terfokus per task sebelum suite penuh.
- Format hanya file yang diubah (`vendor/bin/pint <path>`), jangan memformat seluruh repo.
- Jangan commit `.superpowers/` atau `docs/superpowers/plans/2026-12-12-kinerja-ui-ekspor.md` (milik sesi lain).

## Review Focus

- **Dokumen di subfolder**: unggahan ke subfolder folder sumber harus dihitung; memindahkan dokumen keluar folder sumber harus mengembalikan status ke Belum.
- **Batas periode**: item bulanan tidak boleh menghitung dokumen bertag tahunan (`period_month` null), dan sebaliknya; pergantian Desember→Januari harus memakai tahun yang benar.
- **Akun tanpa data pegawai** (`users.employee_id` null): Dashboard tidak boleh error dan tombol Ajukan JP harus disembunyikan.
- **Verifikasi ganda**: menekan Setujui dua kali tidak boleh membuat dua entri JP atau dua dokumen mirror.
- **Folder/item dihapus atau dinonaktifkan**: halaman `/monitoring` dan Dashboard tetap tampil tanpa exception.
- **Nilai JP tidak wajar** (negatif, nol, >1000, bukan angka): ditolak validasi dan tidak menambah total.
- **Karyawan tanpa tim**: tetap muncul saat filter tim kosong, dan tidak hilang saat filter tim dipakai.

---

### Task 1: Skema database dan model domain

**Files:**
- Create: `database/migrations/2026_12_14_000001_create_monitoring_tables.php`
- Create: `database/migrations/2026_12_14_000002_add_monitoring_tags_to_module_documents_table.php`
- Create: `app/Domain/Monitoring/Models/MonitoringItem.php`
- Create: `app/Domain/Monitoring/Models/MonitoringSubmission.php`
- Create: `app/Domain/Monitoring/Models/MonitoringEntry.php`
- Create: `app/Domain/Monitoring/Models/MonitoringOverride.php`
- Modify: `app/Domain/Shared/Models/ModuleDocument.php`
- Test: `tests/Feature/MonitoringSchemaTest.php`

**Interfaces:**
- Produces:
  - `MonitoringItem` konstanta `TYPE_DOCUMENT='document'`, `TYPE_NUMERIC='numeric'`, `TYPES`, `PERIOD_MONTHLY='monthly'`, `PERIOD_YEARLY='yearly'`, `PERIODS`, `ACCENTS=['bps-blue','bps-green','bps-orange']`; relasi `folder()`, `entries()`, `submissions()`, `overrides()`; scope `active()`; metode `folderIds(): array`, `isDocument(): bool`, `isNumeric(): bool`, `periodLabel(int $year, ?int $month): string`, `formattedTarget(): string`.
  - `MonitoringSubmission` konstanta `STATUS_PENDING/APPROVED/REJECTED`, `STATUSES`; relasi `item()`, `employee()`, `file()`, `reviewer()`; scope `pending()`.
  - `MonitoringEntry` relasi `item()`, `employee()`, `submission()`, `recorder()`.
  - `MonitoringOverride` relasi `item()`, `employee()`, `updater()`.
  - `ModuleDocument` relasi `employee(): BelongsTo`.

- [ ] **Step 1: Tulis test skema yang gagal**

```php
// tests/Feature/MonitoringSchemaTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_skema_dan_relasi_monitoring_tersedia(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);
        $subfolder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => '2026', 'parent_id' => $folder->id]);

        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Jhoni',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan',
            'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1,
            'source_module_key' => 'kinerja',
            'source_folder_id' => $folder->id,
            'is_active' => true,
        ]);

        $submission = MonitoringSubmission::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'title' => 'Workshop Statistik',
            'value' => 8,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        $entry = MonitoringEntry::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'title' => 'Workshop Statistik',
            'value' => 8,
            'source' => 'submission',
            'monitoring_submission_id' => $submission->id,
        ]);

        $override = MonitoringOverride::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'status' => 'done',
        ]);

        $document = ModuleDocument::create([
            'module_folder_id' => $subfolder->id,
            'title' => 'SKP November',
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);

        $this->assertTrue($item->isDocument());
        $this->assertFalse($item->isNumeric());
        $this->assertSame([$folder->id, $subfolder->id], $item->folderIds());
        $this->assertSame($employee->id, $entry->employee->id);
        $this->assertSame($employee->id, $submission->employee->id);
        $this->assertSame($employee->id, $override->employee->id);
        $this->assertSame($employee->id, $document->employee->id);
        $this->assertSame('November 2026', $item->periodLabel(2026, 11));
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringSchemaTest`
Expected: FAIL — tabel/model belum ada.

- [ ] **Step 3: Buat migrasi**

`2026_12_14_000001_create_monitoring_tables.php` membuat empat tabel dengan urutan **items → submissions → entries → overrides** (entries mereferensikan submissions):

```php
Schema::create('monitoring_items', function (Blueprint $table) {
    $table->id();
    $table->string('name', 150);
    $table->string('slug', 150)->unique();
    $table->string('description', 500)->nullable();
    $table->string('type', 20);
    $table->string('period_type', 20);
    $table->decimal('target_value', 8, 2)->default(1);
    $table->string('unit_label', 30)->nullable();
    $table->string('source_module_key', 50)->nullable();
    $table->foreignId('source_folder_id')->nullable()->constrained('module_folders')->nullOnDelete();
    $table->string('icon', 50)->default('o-clipboard-document-check');
    $table->string('accent', 20)->default('bps-blue');
    $table->boolean('is_active')->default(true);
    $table->unsignedInteger('sort_order')->default(0);
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->index(['is_active', 'sort_order']);
});

Schema::create('monitoring_submissions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
    $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
    $table->smallInteger('period_year');
    $table->unsignedTinyInteger('period_month')->nullable();
    $table->string('title', 255);
    $table->date('activity_date')->nullable();
    $table->decimal('value', 8, 2);
    $table->foreignId('file_id')->nullable()->constrained('files')->nullOnDelete();
    $table->string('status', 20)->default('pending');
    $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('reviewed_at')->nullable();
    $table->string('review_note', 500)->nullable();
    $table->timestamps();
    $table->index(['monitoring_item_id', 'employee_id', 'status'], 'monitoring_submissions_status_index');
});

Schema::create('monitoring_entries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
    $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
    $table->smallInteger('period_year');
    $table->unsignedTinyInteger('period_month')->nullable();
    $table->string('title', 255);
    $table->decimal('value', 8, 2);
    $table->string('source', 20)->default('manual');
    $table->foreignId('monitoring_submission_id')->nullable()->constrained('monitoring_submissions')->nullOnDelete();
    $table->string('note', 500)->nullable();
    $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->index(['monitoring_item_id', 'period_year', 'period_month'], 'monitoring_entries_period_index');
    $table->index('employee_id');
});

Schema::create('monitoring_overrides', function (Blueprint $table) {
    $table->id();
    $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
    $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
    $table->smallInteger('period_year');
    $table->unsignedTinyInteger('period_month')->nullable();
    $table->string('status', 20);
    $table->string('note', 500)->nullable();
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->unique(['monitoring_item_id', 'employee_id', 'period_year', 'period_month'], 'monitoring_overrides_unique');
});
```

`2026_12_14_000002_add_monitoring_tags_to_module_documents_table.php`:

```php
Schema::table('module_documents', function (Blueprint $table) {
    $table->foreignId('employee_id')->nullable()->after('created_by')->constrained('employees')->nullOnDelete();
    $table->smallInteger('period_year')->nullable()->after('employee_id');
    $table->unsignedTinyInteger('period_month')->nullable()->after('period_year');
    $table->index(['employee_id', 'period_year', 'period_month'], 'module_documents_monitoring_index');
});
```

`down()` menghapus indeks, kolom, lalu `dropIfExists` empat tabel (urutan terbalik).

- [ ] **Step 4: Buat model**

Semua model memakai `protected $guarded = [];` dan `casts()` bila perlu (`is_active` boolean, `target_value`/`value` decimal:2, `activity_date`/`reviewed_at` date/datetime).

`MonitoringItem::folderIds()` memakai BFS sederhana:

```php
public function folderIds(): array
{
    if (! $this->source_folder_id) {
        return [];
    }

    $ids = [(int) $this->source_folder_id];
    $frontier = $ids;

    while ($frontier !== []) {
        $children = ModuleFolder::query()->whereIn('parent_id', $frontier)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $frontier = array_values(array_diff($children, $ids));
        $ids = array_merge($ids, $frontier);
    }

    return $ids;
}
```

`periodLabel()`: bulanan → `Carbon::create($year, $month ?? 1, 1)->locale('id')->translatedFormat('F Y')`; tahunan → `(string) $year`.
`formattedTarget()`: dokumen → `(int) target_value.' dokumen'`; angka → `number_format((float) target_value, 0, ',', '.').' '.($unit_label ?? '')`.

- [ ] **Step 5: Jalankan test skema**

Run: `php artisan test --filter=MonitoringSchemaTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git switch -c feat/monitoring-kepatuhan
git add database/migrations app/Domain/Monitoring app/Domain/Shared/Models/ModuleDocument.php tests/Feature/MonitoringSchemaTest.php
git commit -m "feat: tambah skema dan model monitoring"
```

---

### Task 2: Izin, rute, dan kerangka halaman detail

**Files:**
- Modify: `database/seeders/RbacSeeder.php`
- Modify: `routes/web.php`
- Create: `app/Livewire/Portal/Monitoring/MonitoringIndex.php`
- Create: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`
- Test: `tests/Feature/MonitoringAccessTest.php`

**Interfaces:**
- Consumes: `MonitoringItem` dari Task 1.
- Produces: rute `monitoring.index` (`GET /monitoring`), komponen `App\Livewire\Portal\Monitoring\MonitoringIndex` dengan properti publik `?int $itemId`, `int $year`, `int $month`, `?int $teamId`, `string $search`; metode `mount(?int $itemId = null, ?int $year = null, ?int $month = null)` memilih item aktif pertama dan menetapkan tahun/bulan `Asia/Jakarta` bila parameter tidak diberikan.

- [ ] **Step 1: Tulis test akses yang gagal**

```php
// tests/Feature/MonitoringAccessTest.php
namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_dan_pengguna_tanpa_izin_ditolak(): void
    {
        $this->get('/monitoring')->assertRedirect('/login');

        $user = User::factory()->create(['username' => 'tanpa_monitoring']);

        $this->actingAs($user)->get('/monitoring')->assertForbidden();
    }

    public function test_pimpinan_dan_ketua_tim_mendapat_izin_monitoring(): void
    {
        $this->seed(RbacSeeder::class);

        $pimpinan = User::factory()->create(['username' => 'pimpinan_uji']);
        $pimpinan->assignRole('Pimpinan');

        $ketua = User::factory()->create(['username' => 'ketua_uji']);
        $ketua->assignRole('Ketua Tim');

        $pegawai = User::factory()->create(['username' => 'pegawai_uji']);
        $pegawai->assignRole('Pegawai');

        $this->assertTrue($pimpinan->can('monitoring.view'));
        $this->assertFalse($pimpinan->can('monitoring.manage'));
        $this->assertTrue($ketua->can('monitoring.view'));
        $this->assertTrue($ketua->can('monitoring.manage'));
        $this->assertFalse($pegawai->can('monitoring.view'));

        $this->actingAs($pimpinan)->get('/monitoring')->assertOk()->assertSee('Monitoring');
    }
}
```

> `RbacSeeder` hanya membuat akun `superadmin`; karena itu test membuat pengguna uji lalu mengaitkan role.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringAccessTest`
Expected: FAIL — rute/permission belum ada.

- [ ] **Step 3: Tambah permission dan rute**

Di `RbacSeeder` tambahkan `monitoring.view`, `monitoring.manage` ke array `$permissions`, lalu:

- `Pimpinan`: `monitoring.view`.
- `Ketua Tim`: `monitoring.view`, `monitoring.manage`.
- `Admin Kepegawaian`: `monitoring.view`, `monitoring.manage`.
- `Pegawai` dan role lain: tidak berubah.

Di `routes/web.php` tambahkan import dan rute di grup `auth`:

```php
Route::get('monitoring', MonitoringIndex::class)->middleware('can:monitoring.view')->name('monitoring.index');
```

- [ ] **Step 4: Buat komponen dan blade kerangka**

`MonitoringIndex`:

```php
public ?int $itemId = null;
public int $year;
public int $month;
public ?int $teamId = null;
public string $search = '';

public function mount(?int $itemId = null, ?int $year = null, ?int $month = null): void
{
    abort_unless(auth()->user()->can('monitoring.view'), 403);

    $now = now()->timezone('Asia/Jakarta');
    $this->year = $year ?? (int) $now->format('Y');
    $this->month = $month ?? (int) $now->format('n');

    $requestedSlug = (string) request()->query('item', '');
    $requested = $requestedSlug !== ''
        ? MonitoringItem::query()->where('slug', $requestedSlug)->first()
        : null;

    $this->itemId = $itemId
        ?? $requested?->id
        ?? MonitoringItem::query()->active()->orderBy('sort_order')->value('id');
}

public function render(): View
{
    return view('livewire.portal.monitoring.monitoring-index', [
        'items' => MonitoringItem::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
    ])->layout('components.layouts.portal', ['title' => 'Monitoring']);
}
```

Blade: layout header "Monitoring", deskripsi singkat, filter tahun/bulan, tab item aktif, dan empty state "Belum ada item monitoring." Gunakan kelas BPS yang sudah dipakai halaman lain (`rounded-2xl border border-border-200 bg-white p-5 shadow-sm`, `bps-tricolor-bar`, warna `bps-blue/green/orange`).

- [ ] **Step 5: Jalankan test akses**

Run: `php artisan test --filter=MonitoringAccessTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add database/seeders/RbacSeeder.php routes/web.php app/Livewire/Portal/Monitoring resources/views/livewire/portal/monitoring tests/Feature/MonitoringAccessTest.php
git commit -m "feat: tambah izin dan halaman monitoring"
```

---

### Task 3: Kelola item monitoring

**Files:**
- Modify: `app/Livewire/Portal/Monitoring/MonitoringIndex.php`
- Modify: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`
- Test: `tests/Feature/MonitoringItemManagementTest.php`

**Interfaces:**
- Produces properti form: `bool $showItemModal`, `?int $editingItemId`, `string $formName`, `string $formType`, `string $formPeriodType`, `?string $formTargetValue`, `?string $formUnitLabel`, `?int $formSourceFolderId`, `string $formIcon`, `string $formAccent`, `?string $formDescription`, `int $formSortOrder`, `bool $formIsActive`.
- Produces metode: `openCreateItem()`, `openEditItem(int $id)`, `closeItemModal()`, `saveItem()`, `toggleItem(int $id)`, `deleteItem(int $id)`.
- Produces computed `getAllFoldersProperty(): Collection` (semua `ModuleFolder` diurutkan `module_key`, `name`).
- Semua metode mutate memanggil `abort_unless(auth()->user()->can('monitoring.manage'), 403)`.

- [ ] **Step 1: Tulis test CRUD yang gagal**

```php
// tests/Feature/MonitoringItemManagementTest.php
namespace Tests\Feature;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringItemManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'pengelola_monitoring']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        $this->viewer = User::factory()->create(['username' => 'pemantau']);
        $this->viewer->givePermissionTo('monitoring.view');
    }

    public function test_pengelola_dapat_membuat_mengubah_menonaktifkan_dan_menghapus_item(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->set('formName', 'SKP Bulanan')
            ->set('formType', MonitoringItem::TYPE_DOCUMENT)
            ->set('formPeriodType', MonitoringItem::PERIOD_MONTHLY)
            ->set('formTargetValue', '1')
            ->set('formSourceFolderId', $folder->id)
            ->set('formAccent', 'bps-blue')
            ->set('formIcon', 'o-document-check')
            ->call('saveItem')
            ->assertHasNoErrors();

        $item = MonitoringItem::where('slug', 'skp-bulanan')->firstOrFail();
        $this->assertSame('kinerja', $item->source_module_key);
        $this->assertSame('1.00', $item->target_value);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openEditItem', $item->id)
            ->set('formName', 'SKP Bulanan Wajib')
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertSame('SKP Bulanan Wajib', $item->fresh()->name);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('toggleItem', $item->id);

        $this->assertFalse($item->fresh()->is_active);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('deleteItem', $item->id);

        $this->assertDatabaseMissing('monitoring_items', ['id' => $item->id]);
    }

    public function test_folder_wajib_untuk_item_dokumen_dan_pengguna_biasa_tidak_boleh_mengelola(): void
    {
        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->set('formName', 'Tanpa Folder')
            ->set('formType', MonitoringItem::TYPE_DOCUMENT)
            ->set('formPeriodType', MonitoringItem::PERIOD_MONTHLY)
            ->call('saveItem')
            ->assertHasErrors('formSourceFolderId');

        Livewire::actingAs($this->viewer)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->assertForbidden();
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringItemManagementTest`
Expected: FAIL — metode belum ada.

- [ ] **Step 3: Implementasi CRUD item**

Aturan `saveItem()`:

- Validasi: `formName` wajib max 150; `formType` in `MonitoringItem::TYPES`; `formPeriodType` in `MonitoringItem::PERIODS`; `formTargetValue` numeric min 0.01; `formUnitLabel` nullable max 30; `formSourceFolderId` wajib bila tipe dokumen, nullable exists `module_folders`; `formIcon` wajib max 50; `formAccent` in `MonitoringItem::ACCENTS`; `formDescription` nullable max 500; `formSortOrder` integer min 0; `formIsActive` boolean.
- `source_module_key` diambil dari `ModuleFolder::find($formSourceFolderId)?->module_key`, bukan input pengguna.
- Slug dibuat dari `Str::slug($formName)` **hanya saat membuat item**; saat mengedit, slug lama dipertahankan agar tautan `?item=` tidak rusak. Bila slug sudah dipakai item lain, tambahkan `-2`, `-3`, dst.
- Saat membuat, `sort_order` default `((int) MonitoringItem::max('sort_order')) + 10` bila `formSortOrder` 0.
- `created_by` diisi `auth()->id()`; catat audit `monitoring.item.created` / `monitoring.item.updated` / `monitoring.item.deleted` lewat `AuditLogger`.

Blade: tombol **Kelola Item** hanya `@can('monitoring.manage')`, modal dengan field Nama, Jenis (Dokumen/Angka), Periode (Bulanan/Tahunan), Target, Satuan (khusus angka), Folder Sumber (optgroup per modul; wajib untuk dokumen), Ikon (input teks nama Heroicon), Warna aksen, Deskripsi, Urutan, Aktif. Tampilkan daftar item di modal dengan tombol Edit/Nonaktifkan/Hapus dan konfirmasi hapus.

- [ ] **Step 4: Jalankan test CRUD**

Run: `php artisan test --filter=MonitoringItemManagementTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/Portal/Monitoring resources/views/livewire/portal/monitoring tests/Feature/MonitoringItemManagementTest.php
git commit -m "feat: tambah pengelolaan item monitoring"
```

---

### Task 4: Penandaan pegawai dan periode pada unggahan dokumen

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/MonitoringDocumentTaggingTest.php`

**Interfaces:**
- Consumes: `MonitoringItem::folderIds()` dan konstanta periode dari Task 1.
- Produces properti: `?int $documentEmployeeId`, `?int $documentPeriodYear`, `?int $documentPeriodMonth`; computed `getMonitoringTagModeProperty(): ?string` (`monthly`/`yearly`/null) dan `getEmployeeOptionsProperty(): Collection`.
- Produces perilaku `saveDocument()` menyimpan tag hanya saat mode tag aktif.

- [ ] **Step 1: Tulis test penandaan yang gagal**

```php
// tests/Feature/MonitoringDocumentTaggingTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDocumentTaggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unggahan_pada_folder_termontor_wajib_pegawai_dan_periode(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);

        $employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja',
            'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $component = Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openUploadDocument', $folder->id)
            ->set('documentTitle', 'SKP November Jhoni')
            ->set('fileUpload', UploadedFile::fake()->create('skp.pdf', 100, 'application/pdf'));

        $component->call('saveDocument')->assertHasErrors(['documentEmployeeId', 'documentPeriodYear']);

        $component->set('documentEmployeeId', $employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentPeriodMonth', 11)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', [
            'title' => 'SKP November Jhoni',
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
    }

    public function test_folder_tidak_termontor_tidak_memerlukan_tag(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload_2']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'Dokumen Lain']);

        Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openUploadDocument', $folder->id)
            ->set('documentTitle', 'Dokumen Biasa')
            ->set('fileUpload', UploadedFile::fake()->create('biasa.pdf', 100, 'application/pdf'))
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', ['title' => 'Dokumen Biasa', 'employee_id' => null]);
    }

    public function test_dokumen_lama_dapat_ditandai_lewat_edit(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload_3']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);
        $employee = Employee::create(['nip' => '199001012020011007', 'name' => 'Sari', 'employment_status' => 'PNS', 'is_active' => true]);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $document = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'SKP Lama',
            'external_url' => 'https://example.go.id/skp-lama',
        ]);

        Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openEditDocument', $document->id)
            ->set('documentEmployeeId', $employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentPeriodMonth', 11)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', [
            'id' => $document->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringDocumentTaggingTest`
Expected: FAIL — properti/field belum ada.

- [ ] **Step 3: Implementasi di `ModuleFolderManager`**

- Tambahkan tiga properti tag dan reset di `resetDocumentForm()`/`closeDocumentModal()`.
- `getMonitoringTagModeProperty()`: bila `targetFolderId` null → null. Muat item aktif yang punya `source_folder_id`; bila `targetFolderId` ada di `folderIds()` item, hasil `monthly` bila ada item bulanan, selain itu `yearly`.
- `getEmployeeOptionsProperty()`: `Employee::query()->where('is_active', true)->where('nip', '!=', '000000000000000000')->orderBy('name')->get(['id','name','nip'])`.
- Validasi di `saveDocument()`:
  - `documentEmployeeId`: wajib bila mode tag aktif, `exists:employees,id` dengan `is_active=true`.
  - `documentPeriodYear`: wajib bila mode aktif, integer 2000–2100.
  - `documentPeriodMonth`: wajib bila mode `monthly`, integer 1–12; bila mode `yearly`, paksa `null`.
- Simpan tag saat membuat dokumen: `employee_id`, `period_year`, `period_month`. Saat mengedit, perbarui tag hanya bila mode tag aktif; bila mode null, **jangan hapus** tag lama.
- `openUploadDocument()` dan `openEditDocument()` mengisi tag dari dokumen (saat edit) atau mengosongkannya (saat buat).

Blade: setelah select **Folder Tujuan**, tampilkan dua atau tiga field kondisional saat `$this->monitoringTagMode !== null`:

- **Pegawai** (select nama + NIP, wajib).
- **Tahun Periode** (number, wajib).
- **Bulan Periode** (select Januari–Desember, hanya saat mode `monthly`).

Beri teks bantuan: "Dokumen ini terhubung ke monitoring, lengkapi pegawai dan periode agar status otomatis terhitung."

- [ ] **Step 4: Jalankan test penandaan**

Run: `php artisan test --filter=MonitoringDocumentTaggingTest`
Expected: PASS.

- [ ] **Step 5: Jalankan ulang test folder yang ada**

Run: `php artisan test --filter=ModuleFolderManagerTest`
Expected: PASS (tidak ada regresi).

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/MonitoringDocumentTaggingTest.php
git commit -m "feat: tambah penandaan pegawai dan periode pada dokumen"
```

---

### Task 5: Layanan perhitungan progres

**Files:**
- Create: `app/Domain/Monitoring/Services/MonitoringProgressService.php`
- Test: `tests/Feature/MonitoringProgressServiceTest.php`

**Interfaces:**
- Consumes: model dari Task 1.
- Produces:
  - `rows(MonitoringItem $item, int $year, ?int $month, ?int $teamId = null, string $search = ''): Collection` — tiap baris `['employee' => Employee, 'done' => bool, 'value' => float, 'documents' => int, 'pending_value' => float]`.
  - `summary(MonitoringItem $item, int $year, ?int $month, ?int $teamId = null): array` — `['total' => int, 'done' => int, 'percentage' => float]`.
  - `statusFor(MonitoringItem $item, int $employeeId, int $year, ?int $month): array` — `['done' => bool, 'value' => float, 'documents' => int, 'pending_value' => float]`.
  - `documentsByEmployee(MonitoringItem $item, int $year, ?int $month): Collection` — kunci `employee_id`, nilai koleksi `ModuleDocument`.
  - `pendingSubmissions(MonitoringItem $item, int $year, ?int $month): Collection`.

- [ ] **Step 1: Tulis test layanan yang gagal**

```php
// tests/Feature/MonitoringProgressServiceTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringProgressServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_dokumen_mengikuti_tag_folder_termasuk_subfolder_dan_override(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $child = ModuleFolder::create(['module_key' => 'kinerja', 'name' => '2026', 'parent_id' => $folder->id]);
        $employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 11)['done']);

        $document = ModuleDocument::create([
            'module_folder_id' => $child->id, 'title' => 'SKP November',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 11,
        ]);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 11)['done']);
        $this->assertSame(1, $service->statusFor($item, $employee->id, 2026, 11)['documents']);

        MonitoringOverride::create([
            'monitoring_item_id' => $item->id, 'employee_id' => $employee->id,
            'period_year' => 2026, 'period_month' => 11, 'status' => 'pending',
        ]);

        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 11)['done']);

        $document->delete();
        MonitoringOverride::query()->update(['status' => 'done']);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 11)['done']);
        $this->assertSame(0, $service->statusFor($item, $employee->id, 2026, 11)['documents']);
    }

    public function test_item_angka_menjumlahkan_entri_dan_mengabaikan_usulan_pending(): void
    {
        $employee = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        MonitoringEntry::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Workshop', 'value' => 8]);
        MonitoringSubmission::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Seminar', 'value' => 5]);

        $service = app(MonitoringProgressService::class);
        $status = $service->statusFor($item, $employee->id, 2026, null);

        $this->assertSame(8.0, $status['value']);
        $this->assertSame(5.0, $status['pending_value']);
        $this->assertFalse($status['done']);

        MonitoringEntry::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Pelatihan', 'value' => 12]);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, null)['done']);
    }

    public function test_ringkasan_hanya_menghitung_pegawai_aktif_dan_filter_tim(): void
    {
        $teamA = \App\Domain\Employee\Models\Team::create(['code' => 'A', 'name' => 'Tim A', 'is_active' => true]);
        $employeeA = Employee::create(['nip' => '199001012020011003', 'name' => 'Ahmad', 'employment_status' => 'PNS', 'is_active' => true, 'team_id' => $teamA->id]);
        Employee::create(['nip' => '199001012020011005', 'name' => 'Tanpa Tim', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011004', 'name' => 'Nonaktif', 'employment_status' => 'PNS', 'is_active' => false]);
        Employee::create(['nip' => '000000000000000000', 'name' => 'Akun Sistem', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'Absensi', 'slug' => 'absensi',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kepegawaian', 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        $this->assertSame(2, $service->summary($item, 2026, 11)['total']);
        $this->assertSame(0, $service->summary($item, 2026, 11)['done']);
        $this->assertSame(1, $service->summary($item, 2026, 11, $teamA->id)['total']);
        $this->assertSame(0, $service->summary($item, 2026, 11, $teamA->id + 999)['total']);
        $this->assertSame(2, $service->rows($item, 2026, 11)->count());
        $this->assertSame($employeeA->id, $service->rows($item, 2026, 11)->first()['employee']->id);
    }

    public function test_periode_tidak_tercampur_dan_folder_hilang_tidak_error(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $other = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'Lain']);
        $employee = Employee::create(['nip' => '199001012020011006', 'name' => 'Sari', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        // Dokumen Desember 2025 tidak boleh dihitung untuk Januari 2026
        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Desember',
            'employee_id' => $employee->id, 'period_year' => 2025, 'period_month' => 12,
        ]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Dokumen di folder lain tidak dihitung
        $outside = ModuleDocument::create([
            'module_folder_id' => $other->id, 'title' => 'SKP Januari',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 1,
        ]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Dipindah ke folder sumber → dihitung; dipindah keluar → kembali Belum
        $outside->update(['module_folder_id' => $folder->id]);
        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 1)['done']);
        $outside->update(['module_folder_id' => $other->id]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Folder sumber dihapus (kolom menjadi null) tidak boleh error
        $item->update(['source_folder_id' => null]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);
        $this->assertSame(0, $service->summary($item, 2026, 1)['done']);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringProgressServiceTest`
Expected: FAIL — kelas layanan belum ada.

- [ ] **Step 3: Implementasi layanan**

Algoritma yang tidak boleh ditebak implementer:

- Daftar pegawai dasar: `Employee::query()->where('is_active', true)->where('nip', '!=', '000000000000000000')->with('team')->when($teamId, fn ($q) => $q->where('team_id', $teamId))->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%")))->orderBy('name')->get()`.
- Item dokumen:
  - Ambil `folderIds()`; bila kosong, hitungan dokumen = 0.
  - Query `ModuleDocument` dengan `whereIn('module_folder_id', $ids)`, `whereNotNull('employee_id')`, `where('period_year', $year)`, lalu `where('period_month', $month)` untuk bulanan atau `whereNull('period_month')` untuk tahunan; `selectRaw('employee_id, COUNT(*) as total')->groupBy('employee_id')->pluck('total', 'employee_id')`.
  - Override: `MonitoringOverride::where('monitoring_item_id', $item->id)->where('period_year', $year)` lalu `where('period_month', $month)` untuk bulanan atau `whereNull('period_month')` untuk tahunan; `pluck('status', 'employee_id')`.
  - `done` = override ada ? override === 'done' : dokumen >= `(float) $item->target_value`; `value` = jumlah dokumen.
- Item angka:
  - `MonitoringEntry` dengan filter item + periode, `selectRaw('employee_id, SUM(value) as total')->groupBy('employee_id')->pluck('total', 'employee_id')`.
  - Pending: `MonitoringSubmission::pending()` dengan filter yang sama, `SUM(value)`.
  - `done` = total >= target; `value` = total; `documents` = 0.
- `summary()` memanggil `rows()` lalu menghitung total/done/percentage (`total > 0 ? round(done / total * 100, 1) : 0.0`).
- `documentsByEmployee()` mengembalikan koleksi yang di-`groupBy('employee_id')`, eager load `file`.

- [ ] **Step 4: Jalankan test layanan**

Run: `php artisan test --filter=MonitoringProgressServiceTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Domain/Monitoring/Services tests/Feature/MonitoringProgressServiceTest.php
git commit -m "feat: tambah layanan progres monitoring"
```

---

### Task 6: Daftar status, filter, dan koreksi manual

**Files:**
- Modify: `app/Livewire/Portal/Monitoring/MonitoringIndex.php`
- Modify: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`
- Test: `tests/Feature/MonitoringDetailTest.php`

**Interfaces:**
- Consumes: `MonitoringProgressService` (Task 5), item CRUD (Task 3).
- Produces properti koreksi: `bool $showCorrectionModal`, `?int $correctionEmployeeId`, `string $correctionStatus`, `?string $correctionNote`; metode `openCorrection(int $employeeId)`, `saveCorrection()`, `clearCorrection(int $employeeId)`.
- Produces properti entri manual: `bool $showEntryModal`, `?int $entryEmployeeId`, `string $entryTitle`, `?string $entryValue`, `?string $entryNote`; metode `openEntry(int $employeeId)`, `saveEntry()`, `deleteEntry(int $entryId)`.
- Produces computed `rows`, `summary`, `teams`, `documentMap`, `selectedItem`, `items`.

- [ ] **Step 1: Tulis test halaman detail yang gagal**

```php
// tests/Feature/MonitoringDetailTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private Employee $employee;
    private MonitoringItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'verifikator']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        $team = Team::create(['code' => 'T1', 'name' => 'Tim Satu', 'is_active' => true]);
        $this->employee = Employee::create([
            'nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS',
            'is_active' => true, 'team_id' => $team->id,
        ]);

        $this->item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'is_active' => true,
        ]);
    }

    public function test_daftar_menampilkan_pegawai_dan_koreksi_manual_menentukan_status(): void
    {
        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->assertSee('Jhoni')
            ->assertSee('Belum')
            ->call('openCorrection', $this->employee->id)
            ->set('correctionStatus', 'done')
            ->set('correctionNote', 'Berkas dikirim via WhatsApp')
            ->call('saveCorrection')
            ->assertHasNoErrors()
            ->assertSee('Sudah');

        $this->assertDatabaseHas('monitoring_overrides', [
            'monitoring_item_id' => $this->item->id,
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'status' => 'done',
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->call('clearCorrection', $this->employee->id)
            ->assertSee('Belum');

        $this->assertDatabaseCount('monitoring_overrides', 0);
    }

    public function test_pengelola_dapat_menambah_dan_menghapus_entri_jp_manual(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $component = Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->call('openEntry', $this->employee->id)
            ->set('entryTitle', 'Workshop Statistik')
            ->set('entryValue', '8')
            ->call('saveEntry')
            ->assertHasNoErrors();

        $entry = MonitoringEntry::firstOrFail();
        $this->assertSame('8.00', $entry->value);

        $component->call('deleteEntry', $entry->id);
        $this->assertDatabaseCount('monitoring_entries', 0);
    }

    public function test_filter_pencarian_dan_tim_menyaring_daftar(): void
    {
        $other = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->set('search', 'Jhoni')
            ->assertSee('Jhoni')
            ->assertDontSee('Rina')
            ->set('search', '')
            ->set('teamId', $this->employee->team_id)
            ->assertSee('Jhoni')
            ->assertDontSee('Rina');
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringDetailTest`
Expected: FAIL — properti/metode belum ada.

- [ ] **Step 3: Implementasi daftar dan aksi**

- Properti filter + `updatedYear()`/`updatedMonth()` tidak diperlukan; computed property akan membaca ulang otomatis.
- `getSelectedItemProperty()`: `MonitoringItem::find($this->itemId)`; bila null atau nonaktif, ambil item aktif pertama. Bila tetap null (belum ada item), `rows` dan `summary` mengembalikan koleksi/array kosong (`['total' => 0, 'done' => 0, 'percentage' => 0.0]`) dan blade menampilkan empty state.
- `getRowsProperty()`: `app(MonitoringProgressService::class)->rows($this->selectedItem, $this->year, $this->monthForItem(), $this->teamId, $this->search)`.
- `getSummaryProperty()`: panggil `summary()` dengan parameter yang sama.
- `monthForItem()`: `$this->selectedItem?->period_type === MonitoringItem::PERIOD_YEARLY ? null : $this->month`.
- `getDocumentMapProperty()`: `documentsByEmployee()` untuk item dokumen, koleksi kosong untuk item angka.
- `getTeamsProperty()`: `Team::query()->orderBy('name')->get()`.
- Koreksi: validasi `correctionStatus` in `['done','pending']`, `correctionNote` nullable max 500; `updateOrCreate` berdasarkan item + pegawai + tahun + bulan; audit `monitoring.correction.saved`. `clearCorrection(int $employeeId)` menghapus baris untuk kombinasi tersebut; audit `monitoring.correction.cleared`.
- Entri manual: hanya untuk item angka; validasi `entryTitle` wajib max 255, `entryValue` numeric 0.01–1000, `entryNote` nullable max 500; buat `MonitoringEntry` dengan `source='manual'`, `recorded_by=auth()->id()`, periode item; audit `monitoring.entry.created`. `deleteEntry()` hanya menghapus entri milik item terpilih; audit `monitoring.entry.deleted`.
- Semua aksi koreksi/entri memerlukan `monitoring.manage` (`authorizeManage()`).

Blade:

- Header filter: Tahun (number), Bulan (select hanya untuk item bulanan), Tim (select), Pencarian (input debounce).
- Tab item (chip) memakai `wire:click="$set('itemId', {{ $item->id }})"`; tampilkan nama + target.
- Ringkasan: `{{ $summary['done'] }}/{{ $summary['total'] }}` + persentase + progress bar.
- Tabel: Nama, NIP, Tim, Status (`Sudah` hijau / `Belum` oranye), Bukti (jumlah dokumen + tautan unduh), Aksi.
- Item dokumen: tombol **Koreksi** membuka modal status + catatan; bila override ada tampilkan catatan dan tombol **Hapus Koreksi** yang memanggil `clearCorrection({{ $row['employee']->id }})`.
- Item angka: tampilkan nilai/target, tombol **Tambah JP** (modal), dan daftar entri dengan tombol hapus.

- [ ] **Step 4: Jalankan test detail**

Run: `php artisan test --filter=MonitoringDetailTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/Portal/Monitoring resources/views/livewire/portal/monitoring tests/Feature/MonitoringDetailTest.php
git commit -m "feat: tambah daftar status dan koreksi monitoring"
```

---

### Task 7: Kartu monitoring di Dashboard

**Files:**
- Create: `app/Livewire/Portal/Monitoring/MonitoringCards.php`
- Create: `resources/views/livewire/portal/monitoring/monitoring-cards.blade.php`
- Modify: `resources/views/portal/dashboard.blade.php` (sisipkan setelah penutup section KPI, sebelum komentar `{{-- Main: Komposisi Pegawai ... --}}`)
- Test: `tests/Feature/MonitoringDashboardTest.php`

**Interfaces:**
- Consumes: `MonitoringProgressService`, model item.
- Produces komponen `MonitoringCards` tanpa properti wajib; render menyiapkan `cards` (koleksi array dengan bentuk `['item' => MonitoringItem, 'year' => int, 'month' => ?int, 'summary' => array, 'status' => ?array, 'pending' => Collection, 'names' => array, 'remaining' => int]`), `canViewAll` (bool), dan `employee` (Employee|null).

- [ ] **Step 1: Tulis test dashboard yang gagal**

```php
// tests/Feature/MonitoringDashboardTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringCards;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDashboardTest extends TestCase
{
    use RefreshDatabase;

    private MonitoringItem $item;
    private Employee $done;
    private Employee $notDone;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $this->item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id,
            'is_active' => true, 'sort_order' => 10,
        ]);

        $this->done = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $this->notDone = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);

        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Jhoni',
            'employee_id' => $this->done->id,
            'period_year' => (int) now()->timezone('Asia/Jakarta')->format('Y'),
            'period_month' => (int) now()->timezone('Asia/Jakarta')->format('n'),
        ]);
    }

    public function test_pemegang_izin_melihat_agregat_dan_nama_yang_belum(): void
    {
        $user = User::factory()->create(['username' => 'pimpinan_monitoring']);
        $user->givePermissionTo('monitoring.view');

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertSee('SKP Bulanan')
            ->assertSee('1/2')
            ->assertSee('Rina')
            ->assertDontSee('Jhoni')
            ->assertSee('Lihat semua');
    }

    public function test_pegawai_hanya_melihat_status_pribadi(): void
    {
        $user = User::factory()->create(['username' => 'pegawai_monitoring', 'employee_id' => $this->notDone->id]);

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertSee('SKP Bulanan')
            ->assertSee('Belum')
            ->assertDontSee('Jhoni')
            ->assertDontSee('Lihat semua');
    }

    public function test_akun_tanpa_pegawai_dan_tanpa_izin_tidak_melihat_kartu(): void
    {
        $user = User::factory()->create(['username' => 'admin_tanpa_pegawai']);

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertDontSee('SKP Bulanan')
            ->assertDontSee('Lihat semua');
    }

    public function test_item_nonaktif_dan_tanpa_item_tidak_menampilkan_section(): void
    {
        $this->item->update(['is_active' => false]);
        $user = User::factory()->create(['username' => 'pemantau_nonaktif']);
        $user->givePermissionTo('monitoring.view');

        Livewire::actingAs($user)->test(MonitoringCards::class)->assertDontSee('SKP Bulanan');
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringDashboardTest`
Expected: FAIL — komponen belum ada.

- [ ] **Step 3: Implementasi komponen**

- `render()`: ambil item aktif (`orderBy('sort_order')->orderBy('name')`). Bila kosong → `cards = collect()`.
- `canViewAll = auth()->user()->can('monitoring.view')`.
- Bila `canViewAll`: untuk tiap item, hitung `summary` dan `rows`, ambil maksimal 3 nama yang `done === false` (item angka: `value < target`), sertakan `remaining = max(0, total - done)`.
- Bila bukan `canViewAll`: `employee = auth()->user()->employee`; bila null → `cards` kosong. Untuk tiap item, hitung `statusFor($item, $employee->id, tahun berjalan, bulan berjalan untuk bulanan)`.
- Gunakan `now()->timezone('Asia/Jakarta')` untuk tahun/bulan.

Blade kartu (grid `sm:grid-cols-2 xl:grid-cols-3`):

- Judul item + periode (`$item->periodLabel($year, $month)`), ikon `x-dynamic-component :component="'heroicon-'.$item->icon"` (bila komponen tidak ada, gunakan `heroicon-o-clipboard-document-check`), warna aksen sesuai `$item->accent`.
- Agregat: `{{ $card['summary']['done'] }}/{{ $card['summary']['total'] }}` + persentase + progress bar.
- Daftar “Belum:” maksimal 3 nama + `+N lainnya`.
- Tautan **Lihat semua** ke `route('monitoring.index', ['item' => $item->slug])` hanya untuk `canViewAll`.
- Kartu pribadi: teks `Sudah` / `Belum` (dokumen) atau `{{ value }}/{{ target }} {{ unit }}` (angka) + tautan modul sumber (`performance.index`, `announcement.index`, `employee.directory` berdasarkan `source_module_key`).

Sisipkan di `dashboard.blade.php` tepat setelah `</section>` penutup KPI (baris sebelum komentar `{{-- Main: Komposisi Pegawai`):

```blade
  {{-- Monitoring Kepatuhan --}}
  <livewire:portal.monitoring.monitoring-cards />
```

- [ ] **Step 4: Jalankan test dashboard**

Run: `php artisan test --filter=MonitoringDashboardTest`
Expected: PASS.

- [ ] **Step 5: Jalankan test dashboard lama**

Run: `php artisan test --filter=DashboardExecutiveTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Monitoring/MonitoringCards.php resources/views/livewire/portal/monitoring/monitoring-cards.blade.php resources/views/portal/dashboard.blade.php tests/Feature/MonitoringDashboardTest.php
git commit -m "feat: tambah kartu monitoring di dashboard"
```

---

### Task 8: Pengajuan dan verifikasi JP

**Files:**
- Create: `app/Domain/Monitoring/Actions/CreateMonitoringSubmissionAction.php`
- Create: `app/Domain/Monitoring/Actions/ApproveMonitoringSubmissionAction.php`
- Create: `app/Domain/Monitoring/Actions/RejectMonitoringSubmissionAction.php`
- Modify: `app/Domain/Shared/Support/FileSource.php` (tambah label `monitoring` => `Monitoring`)
- Modify: `app/Livewire/Portal/Monitoring/MonitoringCards.php`
- Modify: `resources/views/livewire/portal/monitoring/monitoring-cards.blade.php`
- Modify: `app/Livewire/Portal/Monitoring/MonitoringIndex.php`
- Modify: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`
- Test: `tests/Feature/MonitoringJpTest.php`

**Interfaces:**
- Consumes: model Task 1, layanan Task 5, komponen Task 6–7.
- Produces:
  - `CreateMonitoringSubmissionAction::execute(MonitoringItem $item, int $employeeId, string $title, ?string $activityDate, float $value, ?UploadedFile $file = null): MonitoringSubmission`
  - `ApproveMonitoringSubmissionAction::execute(MonitoringSubmission $submission, float $value, ?int $reviewerId = null, ?string $note = null): MonitoringEntry`
  - `RejectMonitoringSubmissionAction::execute(MonitoringSubmission $submission, string $note, ?int $reviewerId = null): void`
- Produces properti modal di `MonitoringCards`: `?int $jpItemId`, `bool $showJpModal`, `string $jpTitle`, `?string $jpActivityDate`, `?string $jpValue`, `$jpFile`; metode `openJpModal(int $itemId)`, `closeJpModal()`, `submitJp()`, `cancelSubmission(int $submissionId)`.
- Produces properti verifikasi di `MonitoringIndex`: `array $verificationValues`, `bool $showRejectModal`, `?int $rejectSubmissionId`, `string $rejectNote`; metode `approveSubmission(int $id)`, `openReject(int $id)`, `rejectSubmission()`.

- [ ] **Step 1: Tulis test JP yang gagal**

```php
// tests/Feature/MonitoringJpTest.php
namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Actions\ApproveMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\CreateMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\RejectMonitoringSubmissionAction;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringCards;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringJpTest extends TestCase
{
    use RefreshDatabase;

    private MonitoringItem $item;
    private Employee $employee;
    private User $user;
    private ModuleFolder $competencyFolder;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->competencyFolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Kompetensi Pegawai']);

        $this->item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->competencyFolder->id,
            'is_active' => true,
        ]);

        $this->employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $this->user = User::factory()->create(['username' => 'pegawai_jp', 'employee_id' => $this->employee->id]);
    }

    public function test_pegawai_mengajukan_jp_dan_pending_tidak_menambah_total(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute(
            $this->item,
            $this->employee->id,
            'Workshop Statistik',
            '2026-03-10',
            8,
            UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        );

        $this->assertSame(MonitoringSubmission::STATUS_PENDING, $submission->status);
        $this->assertSame('monitoring', $submission->file->source_module);

        $status = app(MonitoringProgressService::class)->statusFor($this->item, $this->employee->id, 2026, null);
        $this->assertSame(0.0, $status['value']);
        $this->assertSame(8.0, $status['pending_value']);
    }

    public function test_verifikasi_membuat_entri_dan_mirror_dokumen_serta_tidak_bisa_dua_kali(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute(
            $this->item, $this->employee->id, 'Workshop Statistik', null, 8,
            UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        );

        $reviewer = User::factory()->create(['username' => 'verifikator_jp']);
        $entry = app(ApproveMonitoringSubmissionAction::class)->execute($submission, 10, $reviewer->id, 'Nilai disesuaikan');

        $this->assertSame('10.00', $entry->value);
        $this->assertSame(MonitoringSubmission::STATUS_APPROVED, $submission->fresh()->status);
        $this->assertDatabaseHas('module_documents', [
            'title' => 'Workshop Statistik',
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => null,
            'module_folder_id' => $this->competencyFolder->id,
        ]);
        $this->assertSame(1, ModuleDocument::count());

        $this->expectException(ValidationException::class);
        app(ApproveMonitoringSubmissionAction::class)->execute($submission->fresh(), 10, $reviewer->id);
    }

    public function test_penolakan_wajib_catatan_dan_tidak_membuat_entri(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Seminar', null, 4);

        $this->expectException(ValidationException::class);
        app(RejectMonitoringSubmissionAction::class)->execute($submission, '');
    }

    public function test_pegawai_mengajukan_lewat_kartu_dashboard_dan_tidak_bisa_menilai_negatif(): void
    {
        Livewire::actingAs($this->user)->test(MonitoringCards::class)
            ->call('openJpModal', $this->item->id)
            ->set('jpTitle', 'Workshop Statistik')
            ->set('jpValue', '-1')
            ->call('submitJp')
            ->assertHasErrors('jpValue')
            ->set('jpValue', '8')
            ->set('jpFile', UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'))
            ->call('submitJp')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('monitoring_submissions', [
            'monitoring_item_id' => $this->item->id,
            'employee_id' => $this->employee->id,
            'value' => 8,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);
    }

    public function test_pegawai_dapat_membatalkan_usulan_pending_miliknya(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Workshop', null, 8);

        Livewire::actingAs($this->user)->test(MonitoringCards::class)
            ->call('cancelSubmission', $submission->id);

        $this->assertDatabaseMissing('monitoring_submissions', ['id' => $submission->id]);
    }

    public function test_pengelola_memverifikasi_dari_halaman_detail(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Workshop', null, 8);
        $manager = User::factory()->create(['username' => 'pengelola_jp']);
        $manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        Livewire::actingAs($manager)->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026])
            ->assertSee('Workshop')
            ->set('verificationValues.'.$submission->id, '12')
            ->call('approveSubmission', $submission->id)
            ->assertHasNoErrors();

        $this->assertSame('12.00', MonitoringEntry::firstOrFail()->value);
        $this->assertSame(MonitoringSubmission::STATUS_APPROVED, $submission->fresh()->status);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringJpTest`
Expected: FAIL — action/komponen belum lengkap.

- [ ] **Step 3: Implementasi action**

`CreateMonitoringSubmissionAction`:

- Tolak bila item bukan numeric atau tidak aktif (`ValidationException` dengan pesan Indonesia).
- Validasi nilai 0.01–1000; judul wajib.
- Simpan berkas lewat `StoreFile` dengan direktori `monitoring/jp`, `sourceModule='monitoring'`, `sourceLabel='Monitoring › JP'`.
- Buat `MonitoringSubmission` status `pending`, periode `period_year=now('Asia/Jakarta')->year`, `period_month=null` untuk tahunan / bulan berjalan untuk bulanan.
- Audit `monitoring.submission.created`.

`ApproveMonitoringSubmissionAction` (dalam `DB::transaction`):

- Tolak bila status bukan `pending` (`ValidationException`, pesan "Usulan ini sudah diproses.").
- Validasi nilai 0.01–1000.
- Buat `MonitoringEntry` (`source='submission'`, `monitoring_submission_id`, `recorded_by=$reviewerId ?? auth()->id()`).
- Update submission `approved`, `reviewed_by`, `reviewed_at=now()`, `review_note`.
- Bila submission punya `file_id` dan item punya `source_folder_id`, buat `ModuleDocument` dengan `file_id` yang sama, `title` submission, `employee_id`, `period_year`, `period_month`, `created_by=$reviewerId ?? auth()->id()`.
- Audit `monitoring.submission.approved`.

`RejectMonitoringSubmissionAction`:

- Catatan wajib (trim tidak kosong) → jika kosong `ValidationException`.
- Tolak bila bukan pending.
- Update status `rejected`, `review_note`, `reviewed_by`, `reviewed_at`; audit `monitoring.submission.rejected`.

- [ ] **Step 4: Implementasi modal pengajuan di `MonitoringCards`**

Tambahkan trait `Livewire\WithFileUploads` pada komponen (properti `$jpFile` adalah unggahan sementara).

- `openJpModal(int $itemId)`: pastikan item aktif & numeric, pengguna punya `employee_id`; reset field.
- `submitJp()`: validasi `jpTitle` wajib max 255, `jpActivityDate` nullable date, `jpValue` numeric 0.01–1000, `jpFile` nullable file `mimes:pdf,jpg,jpeg,png|max:10240`; panggil action dengan `employee_id = auth()->user()->employee_id`; tutup modal; dispatch toast "Usulan JP berhasil dikirim dan menunggu verifikasi."
- `cancelSubmission(int $submissionId)`: hanya usulan milik sendiri berstatus pending; hapus file + baris; audit `monitoring.submission.cancelled`.
- Blade: tombol **Ajukan JP** hanya pada kartu numeric milik pegawai; modal berisi Nama Kegiatan, Tanggal Kegiatan, Jumlah JP, Unggah Bukti, dan daftar usulan terakhir milik pegawai (status + tombol Batalkan untuk pending).

- [ ] **Step 5: Implementasi panel verifikasi di `MonitoringIndex`**

- `getPendingSubmissionsProperty()`: `pendingSubmissions()` dari layanan untuk item/periode terpilih, eager load `employee`, `file`.
- Saat render, isi `verificationValues[$id]` dengan nilai usulan bila belum ada (lakukan di `render()` atau computed, jangan menimpa input pengguna).
- `approveSubmission(int $id)`: authorize manage; validasi nilai dari `verificationValues[$id]` (0.01–1000); panggil action; hapus kunci nilai; audit sudah di action; dispatch toast.
- `openReject(int $id)`: authorize manage; set modal; `rejectSubmission()` validasi `rejectNote` wajib max 500 lalu panggil action.
- Blade: panel **Usulan Menunggu Verifikasi** hanya bila item numeric; tabel Nama, Kegiatan, Tanggal, JP diajukan, Bukti (tautan), Nilai verifikasi (input), Aksi Setujui/Tolak.

- [ ] **Step 6: Jalankan test JP**

Run: `php artisan test --filter=MonitoringJpTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Domain/Monitoring/Actions app/Domain/Shared/Support/FileSource.php app/Livewire/Portal/Monitoring resources/views/livewire/portal/monitoring tests/Feature/MonitoringJpTest.php
git commit -m "feat: tambah pengajuan dan verifikasi JP"
```

---

### Task 9: Seeder item bawaan

**Files:**
- Create: `database/seeders/MonitoringItemSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/MonitoringSeederTest.php`

**Interfaces:**
- Consumes: `ModuleFolderSeeder` dan model item.
- Produces empat item idempoten: `skp-bulanan`, `jp-tahunan`, `spt-tahunan`, `absensi-bulanan`.

- [ ] **Step 1: Tulis test seeder yang gagal**

```php
// tests/Feature/MonitoringSeederTest.php
namespace Tests\Feature;

use App\Domain\Monitoring\Models\MonitoringItem;
use Database\Seeders\ModuleFolderSeeder;
use Database\Seeders\MonitoringItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_item_bawaan_secara_idempoten(): void
    {
        $this->seed(ModuleFolderSeeder::class);
        $this->seed(MonitoringItemSeeder::class);
        $this->seed(MonitoringItemSeeder::class);

        $this->assertSame(4, MonitoringItem::count());
        $this->assertDatabaseHas('monitoring_items', [
            'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC,
            'target_value' => 20,
            'unit_label' => 'JP',
        ]);
        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan', 'period_type' => MonitoringItem::PERIOD_MONTHLY]);
    }

    public function test_folder_yang_tidak_ada_dilewati_tanpa_error(): void
    {
        $this->seed(ModuleFolderSeeder::class);
        \App\Domain\Shared\Models\ModuleFolder::where('module_key', 'pengumuman')->delete();

        $this->seed(MonitoringItemSeeder::class);

        $this->assertDatabaseMissing('monitoring_items', ['slug' => 'spt-tahunan']);
        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan']);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=MonitoringSeederTest`
Expected: FAIL — seeder belum ada.

- [ ] **Step 3: Implementasi seeder**

Definisi item (folder dicari berdasarkan `module_key` + `name`; bila tidak ditemukan, `continue`):

| slug | name | type | period | target | folder | ikon | aksen |
|---|---|---|---|---|---|---|---|
| `skp-bulanan` | SKP Bulanan | document | monthly | 1 | kinerja / `SKP Bulanan dan Tahunan, PPK per Tahun` | `o-document-check` | `bps-blue` |
| `jp-tahunan` | JP Tahunan | numeric | yearly | 20 | kepegawaian / `Kompetensi Pegawai` | `o-academic-cap` | `bps-green` |
| `spt-tahunan` | Bukti Lapor SPT | document | yearly | 1 | pengumuman / `Bukti Lapor SPT` | `o-receipt-percent` | `bps-orange` |
| `absensi-bulanan` | Absensi Pegawai | document | monthly | 1 | kepegawaian / `Absensi Pegawai` | `o-calendar-days` | `bps-blue` |

Gunakan `MonitoringItem::firstOrCreate(['slug' => $slug], [...])` agar perubahan admin tidak tertimpa saat seeder dijalankan ulang. `sort_order` 10/20/30/40. `description` singkat berbahasa Indonesia.

Tambahkan `MonitoringItemSeeder::class` ke `DatabaseSeeder` **setelah** `ModuleFolderSeeder`.

- [ ] **Step 4: Jalankan test seeder**

Run: `php artisan test --filter=MonitoringSeederTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/seeders/MonitoringItemSeeder.php database/seeders/DatabaseSeeder.php tests/Feature/MonitoringSeederTest.php
git commit -m "feat: tambah item monitoring bawaan"
```

---

### Task 10: Dokumentasi, build, verifikasi penuh, dan PR

**Files:**
- Modify: `PRD.md` (aditif)
- Modify: `docs/superpowers/specs/2026-12-14-monitoring-kepatuhan-design.md` (hanya bila ada penyimpangan saat implementasi)

- [ ] **Step 1: Tambahkan catatan PRD secara aditif**

Di bawah bagian modul terkait (setelah `### 5.17 Audit Log` atau di akhir daftar modul), tambahkan:

```markdown
### 5.18 Monitoring Kepatuhan (Aditif — Desember 2026)

- Monitoring kepatuhan pengumpulan dokumen dan jam pelatihan (JP) per pegawai, dapat dikonfigurasi sebagai beberapa item.
- Dua jenis item: berbasis dokumen (status otomatis dari dokumen folder yang ditandai pegawai + periode, dapat dikoreksi manual) dan berbasis angka (akumulasi JP terhadap target, usulan pegawai diverifikasi pengelola).
- Kartu ringkasan tampil di Dashboard; halaman detail `/monitoring` menyediakan filter periode/tim, koreksi, verifikasi, dan pengelolaan item tanpa menambah item sidebar.
- Izin baru `monitoring.view` dan `monitoring.manage`; pegawai biasa hanya melihat status pribadi dan dapat mengajukan JP.
```

- [ ] **Step 2: Jalankan Pint pada file yang diubah**

Run: `vendor/bin/pint app/Domain/Monitoring app/Livewire/Portal/Monitoring app/Livewire/Portal/Shared/ModuleFolderManager.php database/migrations/2026_12_14_000001_create_monitoring_tables.php database/migrations/2026_12_14_000002_add_monitoring_tags_to_module_documents_table.php database/seeders/MonitoringItemSeeder.php database/seeders/RbacSeeder.php database/seeders/DatabaseSeeder.php routes/web.php app/Domain/Shared/Support/FileSource.php app/Domain/Shared/Models/ModuleDocument.php tests/Feature/MonitoringSchemaTest.php tests/Feature/MonitoringAccessTest.php tests/Feature/MonitoringItemManagementTest.php tests/Feature/MonitoringDocumentTaggingTest.php tests/Feature/MonitoringProgressServiceTest.php tests/Feature/MonitoringDetailTest.php tests/Feature/MonitoringDashboardTest.php tests/Feature/MonitoringJpTest.php tests/Feature/MonitoringSeederTest.php`
Expected: tidak ada error.

- [ ] **Step 3: Jalankan seluruh test**

Run: `php artisan test`
Expected: seluruh test PASS (termasuk 223 test lama). Bila lambat, jalankan di background dan tunggu sampai selesai.

- [ ] **Step 4: Build aset**

Run: `npm run build`
Expected: sukses, menghasilkan `public/build/manifest.json` baru.

- [ ] **Step 5: Periksa diff dan file tak terlacak**

Run: `git status --short; git diff --check`
Expected: hanya file fitur yang berubah; `.superpowers/` dan plan lama tetap untracked dan tidak di-commit.

- [ ] **Step 6: Commit dokumentasi dan build**

```bash
git add PRD.md docs/superpowers/specs/2026-12-14-monitoring-kepatuhan-design.md docs/superpowers/plans/2026-12-14-monitoring-kepatuhan.md
git commit -m "docs: catat modul monitoring kepatuhan di PRD"
```

> `public/build` diabaikan `.gitignore`; hasil build hanya diunggah saat deploy, tidak di-commit.

- [ ] **Step 7: Push branch dan buat PR**

```bash
git push -u origin feat/monitoring-kepatuhan
```

Buka `https://github.com/Stackpilot02/Bagasta/compare/main...feat/monitoring-kepatuhan?expand=1` dan buat Pull Request berjudul **"feat: monitoring kepatuhan pengumpulan dokumen dan JP"** dengan ringkasan: fitur, migrasi baru, izin baru, langkah deploy, dan hasil test. **Jangan merge sendiri**; tunggu review user.

- [ ] **Step 8: Setelah PR disetujui dan di-merge, deploy produksi**

Jalankan dari worktree:

```bash
ssh -i "$env:USERPROFILE\.ssh\Opencode" -p 2223 baga7755@203.175.8.148 "cd /home/baga7755/bagasta && php artisan migrate --force && php artisan db:seed --class=RbacSeeder --force && php artisan db:seed --class=MonitoringItemSeeder --force && php artisan optimize:clear && php artisan optimize"
```

Unggah `public/build` dan view yang berubah dengan `scp` (jangan unggah `.env`/`bootstrap/cache/*.php`):

```bash
scp -r -i "$env:USERPROFILE\.ssh\Opencode" -P 2223 public/build baga7755@203.175.8.148:/home/baga7755/bagasta/public/
scp -i "$env:USERPROFILE\.ssh\Opencode" -P 2223 resources/views/portal/dashboard.blade.php baga7755@203.175.8.148:/home/baga7755/bagasta/resources/views/portal/
scp -r -i "$env:USERPROFILE\.ssh\Opencode" -P 2223 resources/views/livewire/portal/monitoring baga7755@203.175.8.148:/home/baga7755/bagasta/resources/views/livewire/portal/
scp -i "$env:USERPROFILE\.ssh\Opencode" -P 2223 resources/views/livewire/portal/shared/module-folder-manager.blade.php baga7755@203.175.8.148:/home/baga7755/bagasta/resources/views/livewire/portal/shared/
```

Lalu pastikan izin aset:

```bash
ssh -i "$env:USERPROFILE\.ssh\Opencode" -p 2223 baga7755@203.175.8.148 "cd /home/baga7755/bagasta && find public/build -type d -exec chmod 755 {} \; && find public/build -type f -exec chmod 644 {} \; && chmod -R 755 public/build"
```

Verifikasi produksi:

- `/login` HTTP 200.
- `/monitoring` sebagai Super Admin HTTP 200 dan memuat "Monitoring".
- Dashboard memuat kartu SKP/JP.
- Unggah dokumen SKP dengan tag pegawai + bulan → status berubah menjadi Sudah.
- Ajukan JP sebagai pegawai → muncul di panel verifikasi → setujui → total JP bertambah dan dokumen muncul di folder Kompetensi Pegawai.
- Tidak ada error baru di `storage/logs/laravel.log`.

---

## Catatan Eksekusi

- Urutan task wajib: 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10. Task 4 dan 5 dapat dikerjakan paralel setelah Task 1–3, tetapi jangan menggabungkan commit.
- Bila menemukan kebutuhan yang tidak tercakup desain (mis. tenggat, ekspor), **jangan improvisasi**: catat sebagai `// TODO: konfirmasi` dan tanyakan ke user.
- Setiap task diakhiri test hijau + commit kecil berbahasa Indonesia.
- Branch `feat/monitoring-kepatuhan` tidak boleh di-push ke `main`; integrasi hanya lewat PR.
