# JP dari Sertifikat Folder Kompetensi Pegawai — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dokumen yang diunggah/diedit di folder yang terhubung ke item monitoring numerik (JP Tahunan / Kompetensi Pegawai) wajib menyertakan Jumlah JP dan otomatis membuat/memperbarui entri JP terverifikasi yang tertaut ke dokumen, sehingga JP langsung terhitung.

**Architecture:** Tambah kolom nullable `monitoring_entries.module_document_id` (FK cascade ke `module_documents` + unique per item) sebagai penghubung. `ModuleFolderManager` menampilkan field `documentJpValues[item_id]` saat folder tujuan mencakup item numerik aktif, memvalidasi 0,01–1.000, lalu menyinkronkan `MonitoringEntry` (`source='document'`) setelah dokumen tersimpan. Perhitungan monitoring yang ada tidak diubah.

**Tech Stack:** PHP 8.3, Laravel 13, Livewire 4.4, PHPUnit 12.5, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-16-jp-sertifikat-folder-kompetensi-design.md`

## Global Constraints

- Komentar, pesan commit, dan dokumentasi Bahasa Indonesia.
- Tanpa perubahan skema `module_documents`; hanya menambah kolom di `monitoring_entries` lewat migrasi baru.
- Batas nilai JP: minimal 0,01 dan maksimal 1.000 (selaras aturan monitoring yang ada).
- Alur usulan JP (`monitoring_submissions`), entri manual, dan item bertipe `document` tidak berubah.
- Entri tertaut harus ikut terhapus saat dokumen/folder dihapus (FK `cascadeOnDelete`) dan saat dokumen dipindah keluar dari folder JP.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Skema penghubung tersedia dan migrasi bisa rollback → test skema di Task 1.
- Unggah sertifikat di folder JP tanpa Jumlah JP ditolak; dengan JP langsung menambah total JP → test Task 2.
- Edit JP memperbarui entri yang sama (tidak duplikat) → test Task 2.
- Hapus dokumen/folder atau pindah ke folder non-JP menghapus entri tertaut sehingga JP tidak menggantung → test Task 2.
- 35 dokumen lama tanpa JP dapat diedit untuk menambah entri → test Task 2.
- Folder dengan item dokumen / folder non-monitoring tidak berubah → test lama `MonitoringDocumentTaggingTest` tetap lulus.

---

### Task 1: Skema penghubung `monitoring_entries.module_document_id`

**Files:**
- Create: `database/migrations/2026_12_16_000001_add_module_document_id_to_monitoring_entries_table.php`
- Modify: `app/Domain/Monitoring/Models/MonitoringEntry.php`
- Test: `tests/Feature/MonitoringSchemaTest.php`

**Interfaces:**
- Consumes: tabel `monitoring_entries` dan `module_documents` (sudah ada).
- Produces: kolom `monitoring_entries.module_document_id` nullable FK cascade + unique `(module_document_id, monitoring_item_id)`; relasi `MonitoringEntry::document(): BelongsTo` ke `ModuleDocument`.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `MonitoringSchemaTest.php` (import `Illuminate\Support\Facades\Schema;`):

```php
public function test_tabel_monitoring_entries_memiliki_module_document_id(): void
{
    $this->assertTrue(Schema::hasColumn('monitoring_entries', 'module_document_id'));
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=test_tabel_monitoring_entries_memiliki_module_document_id`
Expected: FAIL (kolom belum ada).

- [ ] **Step 3: Buat migrasi dan relasi model**

Buat `database/migrations/2026_12_16_000001_add_module_document_id_to_monitoring_entries_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitoring_entries', function (Blueprint $table) {
            $table->foreignId('module_document_id')
                ->nullable()
                ->after('monitoring_submission_id')
                ->constrained('module_documents')
                ->cascadeOnDelete();
            $table->unique(['module_document_id', 'monitoring_item_id'], 'monitoring_entries_document_item_unique');
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_entries', function (Blueprint $table) {
            $table->dropUnique('monitoring_entries_document_item_unique');
            $table->dropConstrainedForeignId('module_document_id');
        });
    }
};
```

Di `MonitoringEntry.php`, tambahkan import `App\Domain\Shared\Models\ModuleDocument` dan relasi:

```php
public function document(): BelongsTo
{
    return $this->belongsTo(ModuleDocument::class, 'module_document_id');
}
```

- [ ] **Step 4: Jalankan test skema dan pastikan lulus**

Run: `php artisan test --filter="MonitoringSchemaTest"`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_12_16_000001_add_module_document_id_to_monitoring_entries_table.php app/Domain/Monitoring/Models/MonitoringEntry.php tests/Feature/MonitoringSchemaTest.php
git commit -m "feat: tambah relasi dokumen pada entri monitoring JP"
```

---

### Task 2: Field Jumlah JP dan sinkronisasi entri pada dokumen

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php`
- Test: `tests/Feature/MonitoringDocumentJpTest.php` (baru)

**Interfaces:**
- Consumes: `MonitoringEntry::document()`, `MonitoringItem::folderIds()`, `MonitoringProgressService::statusFor(MonitoringItem $item, int $employeeId, int $year, ?int $month): array` (sudah ada).
- Produces: properti publik `ModuleFolderManager::$documentJpValues` (array `item_id => nilai`), properti terhitung `numericMonitoringItems` (koleksi item numerik aktif yang folder sumbernya mencakup `targetFolderId`), dan sinkronisasi entri `MonitoringEntry` (`source = 'document'`, `module_document_id` terisi).

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/MonitoringDocumentJpTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Services\MonitoringProgressService;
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

class MonitoringDocumentJpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Employee $employee;

    private ModuleFolder $folder;

    private ModuleFolder $subfolder;

    private ModuleFolder $otherFolder;

    private MonitoringItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('pegawai.manage', 'web');
        Permission::findOrCreate('pegawai.view', 'web');

        $this->user = User::factory()->create(['username' => 'petugas_kompetensi']);
        $this->user->givePermissionTo(['pegawai.manage', 'pegawai.view']);

        $this->folder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Kompetensi Pegawai']);
        $this->subfolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Tahun 2026', 'parent_id' => $this->folder->id]);
        $this->otherFolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Dokumen Lain']);

        $this->employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);

        $this->item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);
    }

    private function uploadCertificate(array $jpValues = []): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->subfolder->id)
            ->set('documentTitle', 'Workshop Statistik')
            ->set('fileUpload', UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'))
            ->set('documentEmployeeId', $this->employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentJpValues', $jpValues);
    }

    public function test_unggah_sertifikat_folder_jp_tanpa_jumlah_jp_ditolak(): void
    {
        $this->uploadCertificate()->call('saveDocument')->assertHasErrors("documentJpValues.{$this->item->id}");

        $this->assertSame(0, ModuleDocument::count());
        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_unggah_sertifikat_dengan_jp_langsung_terhitung(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();

        $document = ModuleDocument::firstOrFail();
        $this->assertSame($this->subfolder->id, $document->module_folder_id);
        $this->assertSame($this->employee->id, $document->employee_id);

        $entry = MonitoringEntry::firstOrFail();
        $this->assertSame($document->id, $entry->module_document_id);
        $this->assertSame($this->item->id, $entry->monitoring_item_id);
        $this->assertSame('document', $entry->source);
        $this->assertSame('8.00', $entry->value);

        $status = app(MonitoringProgressService::class)->statusFor($this->item, $this->employee->id, 2026, null);
        $this->assertSame(8.0, $status['value']);
    }

    public function test_edit_jp_memperbarui_entri_yang_sama(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->assertSet("documentJpValues.{$this->item->id}", fn ($value) => (float) $value === 8.0)
            ->set("documentJpValues.{$this->item->id}", '10')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, MonitoringEntry::count());
        $this->assertSame('10.00', MonitoringEntry::firstOrFail()->value);
    }

    public function test_hapus_dokumen_menghapus_entri_jp_tertaut(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('deleteDocument', $document->id);

        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_pindah_dokumen_ke_folder_non_jp_menghapus_entri(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->set('targetFolderId', $this->otherFolder->id)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame($this->otherFolder->id, $document->fresh()->module_folder_id);
        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_dokumen_lama_tanpa_jp_dapat_diedit_untuk_menambah_entri(): void
    {
        $document = ModuleDocument::create([
            'module_folder_id' => $this->subfolder->id,
            'title' => 'Sertifikat Lama',
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'created_by' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->set("documentJpValues.{$this->item->id}", '6')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('monitoring_entries', [
            'module_document_id' => $document->id,
            'monitoring_item_id' => $this->item->id,
            'value' => 6,
            'source' => 'document',
        ]);
    }
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=MonitoringDocumentJpTest`
Expected: FAIL — properti `documentJpValues` tidak ada / validasi dan sinkronisasi entri belum dibuat.

- [ ] **Step 3: Implementasikan properti dan sinkronisasi di `ModuleFolderManager`**

Tambahkan import `App\Domain\Monitoring\Models\MonitoringEntry`. Tambahkan properti publik:

```php
// Nilai JP per item numerik saat upload/edit dokumen di folder termonitor.
public array $documentJpValues = [];
```

Tambahkan helper dan properti terhitung:

```php
public function getNumericMonitoringItemsProperty(): Collection
{
    return $this->numericMonitoringItemsForFolder($this->targetFolderId);
}

private function numericMonitoringItemsForFolder(?int $folderId): Collection
{
    if ($folderId === null) {
        return collect();
    }

    return MonitoringItem::query()
        ->active()
        ->where('type', MonitoringItem::TYPE_NUMERIC)
        ->whereNotNull('source_folder_id')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn (MonitoringItem $item) => in_array((int) $folderId, $item->folderIds(), true))
        ->values();
}
```

- `resetDocumentForm()`: tambahkan `$this->documentJpValues = [];`.
- `openEditDocument()`: setelah mengisi tag monitoring, isi nilai JP dari entri tertaut:

```php
$this->documentJpValues = [];
foreach ($this->numericMonitoringItemsForFolder($document->module_folder_id) as $jpItem) {
    $entry = MonitoringEntry::query()
        ->where('module_document_id', $document->id)
        ->where('monitoring_item_id', $jpItem->id)
        ->first();
    $this->documentJpValues[$jpItem->id] = $entry ? (string) (float) $entry->value : '';
}
```

- `saveDocument()`: setelah aturan validasi yang ada, tambahkan aturan dinamis untuk item numerik pada folder tujuan:

```php
foreach ($this->numericMonitoringItemsForFolder($this->targetFolderId) as $jpItem) {
    $this->validate([
        "documentJpValues.{$jpItem->id}" => ['required', 'numeric', 'min:0.01', 'max:1000'],
    ], [
        "documentJpValues.{$jpItem->id}.required" => 'Jumlah '.($jpItem->unit_label ?: 'JP').' wajib diisi untuk sertifikat di folder ini.',
    ]);
}
```

- Setelah `$savedDocument` tersimpan (sebelum menutup modal), panggil `$this->syncDocumentJpEntries($savedDocument);` dan tambahkan method:

```php
private function syncDocumentJpEntries(ModuleDocument $document): void
{
    $items = $this->numericMonitoringItemsForFolder($document->module_folder_id);
    $itemIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();

    // Hapus entri untuk item yang tidak lagi terkait (mis. dokumen dipindah keluar folder JP).
    MonitoringEntry::query()
        ->where('module_document_id', $document->id)
        ->when($itemIds !== [], fn ($query) => $query->whereNotIn('monitoring_item_id', $itemIds))
        ->delete();

    foreach ($items as $item) {
        $value = (float) ($this->documentJpValues[$item->id] ?? 0);
        if ($value < 0.01) {
            continue;
        }

        MonitoringEntry::updateOrCreate(
            [
                'module_document_id' => $document->id,
                'monitoring_item_id' => $item->id,
            ],
            [
                'employee_id' => $document->employee_id,
                'period_year' => $document->period_year,
                'period_month' => $document->period_month,
                'title' => $document->title,
                'value' => $value,
                'source' => 'document',
                'recorded_by' => auth()->id(),
            ],
        );
    }
}
```

Catatan: `resetDocumentForm()` dipanggil sebelum `documentEmployeeId`/`documentPeriodYear` diisi pada `openEditDocument()`, jadi pastikan `documentJpValues` diisi SETELAH `targetFolderId` diset.

- [ ] **Step 4: Tambahkan input Jumlah JP di view modal dokumen**

Di `resources/views/livewire/portal/shared/module-folder-manager.blade.php`, di dalam `@if($this->monitoringTagMode !== null)` setelah field Bulan Periode, tambahkan:

```blade
@foreach($this->numericMonitoringItems as $jpItem)
  <div>
    <label class="mb-1 block text-xs font-semibold text-ink-700">Jumlah {{ $jpItem->unit_label ?: 'JP' }} ({{ $jpItem->name }}) *</label>
    <input
      type="number"
      step="0.01"
      min="0.01"
      max="1000"
      wire:model="documentJpValues.{{ $jpItem->id }}"
      placeholder="Contoh: 8"
      class="w-full rounded-xl border border-border-300 px-3.5 py-2 text-sm text-ink-900 focus:border-bps-blue-500 focus:outline-none focus:ring-2 focus:ring-bps-blue-500/20"
    />
    @error('documentJpValues.'.$jpItem->id) <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
  </div>
@endforeach
```

- [ ] **Step 5: Jalankan test Task 2 dan test terkait, pastikan lulus**

Run: `php artisan test --filter="MonitoringDocumentJpTest|MonitoringDocumentTaggingTest|MonitoringJpTest|MonitoringSchemaTest"`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/MonitoringDocumentJpTest.php
git commit -m "feat: catat JP dari sertifikat yang diunggah ke folder kompetensi"
```

---

### Task 3: Regresi, dokumentasi PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambah bagian 9.22 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1–2.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test database/migrations/2026_12_16_000001_add_module_document_id_to_monitoring_entries_table.php app/Domain/Monitoring/Models/MonitoringEntry.php app/Livewire/Portal/Shared/ModuleFolderManager.php tests/Feature/MonitoringDocumentJpTest.php tests/Feature/MonitoringSchemaTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah `### 9.22 JP dari Sertifikat di Folder Kompetensi Pegawai (Aditif — Desember 2026)` yang menjelaskan: unggahan/edit dokumen di folder yang terhubung ke item monitoring numerik wajib mengisi Jumlah JP (0,01–1.000); sistem otomatis membuat/memperbarui entri JP terverifikasi yang tertaut dokumen (`monitoring_entries.module_document_id`); edit/hapus/pindah folder ikut menyinkronkan entri; dokumen lama dapat diisi JP lewat Edit Metadata; tanpa mengubah alur usulan JP, item dokumen, atau skema `module_documents`.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-jp-sertifikat-folder-kompetensi-design.md docs/superpowers/plans/2026-12-16-jp-sertifikat-folder-kompetensi.md
git commit -m "docs: catat pencatatan JP dari sertifikat folder kompetensi"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
