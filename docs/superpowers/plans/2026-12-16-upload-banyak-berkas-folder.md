# Upload Banyak Berkas ke Satu Folder — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Form Upload Dokumen (mode tambah) dapat menerima banyak berkas sekaligus ke folder tujuan yang sama; setiap berkas menjadi satu dokumen dengan judul dari nama berkas dan metadata/JP bersama.

**Architecture:** `ModuleFolderManager` mendapat properti `fileUploads` (array) untuk mode tambah; `fileUpload` tunggal tetap untuk mode edit (dan fallback test lama). `saveDocument()` memvalidasi daftar berkas (maks 20, 25 MB/berkas), lalu membuat `ModuleDocument` per berkas dalam satu transaksi beserta `MonitoringEntry` JP per dokumen; kegagalan transaksi membersihkan berkas fisik yang sudah tersimpan. View menampilkan input `multiple` pada mode tambah.

**Tech Stack:** Laravel 13, Livewire 4.4 (WithFileUploads), PHPUnit 12.5, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-16-upload-banyak-berkas-folder-design.md`

## Global Constraints

- Maksimal 20 berkas per unggahan, 25 MB per berkas, tipe sama seperti sekarang: `pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip`.
- Judul multi-berkas otomatis dari nama berkas tanpa ekstensi (maks 255 karakter; fallback `Dokumen`). Judul manual hanya untuk satu berkas/tautan.
- Metadata bersama (folder, keterangan, tag pegawai/tahun/bulan, `documentJpValues`) berlaku untuk semua dokumen hasil multi-upload; tiap dokumen folder JP mendapat `MonitoringEntry` tertaut sendiri.
- Mode edit tetap mengganti satu berkas (`fileUpload`); mode tambah memakai `fileUploads`; bila `fileUploads` kosong tetapi `fileUpload` terisi (kompatibilitas test/lama), diperlakukan sebagai satu berkas.
- Multi-berkas + tautan eksternal ditolak dengan error `externalUrl`; tanpa berkas dan tanpa tautan → error `fileUploads` (mode tambah) / `fileUpload` (mode edit).
- Semua pembuatan dokumen + entri JP dalam `DB::transaction`; bila gagal, berkas fisik yang sudah tersimpan dihapus.
- Komentar, pesan commit, dan dokumentasi Bahasa Indonesia.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file PHP yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Unggah 3 berkas ke folder yang sama menghasilkan 3 dokumen dengan judul dari nama berkas → test Task 1.
- Multi-upload di folder JP membuat 2 dokumen + 2 entri JP bernilai sama, total JP terakumulasi → test Task 1.
- Judul manual diabaikan saat multi-berkas, tetapi tetap dipakai untuk satu berkas → test Task 1.
- Batas 20 berkas, multi + tautan eksternal, dan tanpa berkas/tautan ditolak tanpa membuat data → test Task 1.
- Perilaku lama (single `fileUpload`, mode edit, tautan eksternal, tag monitoring) tidak berubah → test lama tetap lulus.
- Kegagalan di tengah pembuatan multi-dokumen tidak menyisakan dokumen/berkas parsial → test/verifikasi Task 1.

---

### Task 1: Multi-upload di `ModuleFolderManager` dan view modal

**Files:**
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php` (`saveDocument()` sekitar baris 455–600, `resetDocumentForm()` sekitar baris 720-an, properti sekitar `$fileUpload`)
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php` (blok input berkas & label Judul Dokumen di modal dokumen, sekitar baris 815–850)
- Test: `tests/Feature/ModuleFolderMultiUploadTest.php` (baru)

**Interfaces:**
- Consumes: `StoreFile::handle(UploadedFile $upload, string $directory, string $sourceModule, ?string $sourceLabel = null, ?string $externalUrl = null, ?int $uploadedBy = null): File`, `syncDocumentJpEntries(ModuleDocument $document): void`, `MonitoringItem::folderIds()` (sudah ada).
- Produces: `ModuleFolderManager::$fileUploads` (`array`, default `[]`); perilaku `saveDocument()` untuk create multi/single/link dan edit single.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/ModuleFolderMultiUploadTest.php`:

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

class ModuleFolderMultiUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ModuleFolder $folder;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('pegawai.manage', 'web');
        Permission::findOrCreate('pegawai.view', 'web');

        $this->user = User::factory()->create(['username' => 'petugas_multi_upload']);
        $this->user->givePermissionTo(['pegawai.manage', 'pegawai.view']);

        $this->folder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Dokumen Umum']);
        $this->employee = Employee::create([
            'nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true,
        ]);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    public function test_upload_tiga_berkas_membuat_tiga_dokumen_dengan_judul_dari_nama_berkas(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [
                $this->pdf('Laporan Satu.pdf'),
                $this->pdf('Laporan Dua.pdf'),
                $this->pdf('Laporan Tiga.pdf'),
            ])
            ->set('documentTitle', 'Judul Diabaikan')
            ->set('documentDescription', 'Keterangan bersama')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(3, ModuleDocument::count());
        $this->assertEqualsCanonicalizing(
            ['Laporan Satu', 'Laporan Dua', 'Laporan Tiga'],
            ModuleDocument::pluck('title')->all(),
        );
        $this->assertSame(3, ModuleDocument::where('module_folder_id', $this->folder->id)->where('description', 'Keterangan bersama')->whereNotNull('file_id')->count());
        $this->assertCount(3, Storage::disk('local')->allFiles('module-documents/kepegawaian'));
    }

    public function test_multi_upload_folder_jp_membuat_entri_per_dokumen(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('Sertifikat A.pdf'), $this->pdf('Sertifikat B.pdf')])
            ->set('documentEmployeeId', $this->employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentJpValues', [$item->id => '5'])
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(2, ModuleDocument::count());
        $this->assertSame(2, MonitoringEntry::count());
        $this->assertSame(2, MonitoringEntry::where('monitoring_item_id', $item->id)->where('value', 5)->where('source', 'document')->count());
        $this->assertSame(10.0, app(MonitoringProgressService::class)->statusFor($item, $this->employee->id, 2026, null)['value']);
    }

    public function test_satu_berkas_dengan_judul_manual_tetap_memakai_judul_manual(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('Berkas.pdf')])
            ->set('documentTitle', 'Judul Manual')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, ModuleDocument::count());
        $this->assertSame('Judul Manual', ModuleDocument::firstOrFail()->title);
    }

    public function test_lebih_dari_dua_puluh_berkas_ditolak(): void
    {
        $files = [];
        for ($i = 1; $i <= 21; $i++) {
            $files[] = $this->pdf('Berkas '.$i.'.pdf');
        }

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', $files)
            ->call('saveDocument')
            ->assertHasErrors('fileUploads');

        $this->assertSame(0, ModuleDocument::count());
    }

    public function test_multi_berkas_dengan_tautan_eksternal_ditolak(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('A.pdf'), $this->pdf('B.pdf')])
            ->set('externalUrl', 'https://contoh.test/tautan')
            ->call('saveDocument')
            ->assertHasErrors('externalUrl');

        $this->assertSame(0, ModuleDocument::count());
    }

    public function test_tanpa_berkas_dan_tanpa_tautan_menghasilkan_error(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('documentTitle', 'Tanpa Berkas')
            ->call('saveDocument')
            ->assertHasErrors('fileUploads');

        $this->assertSame(0, ModuleDocument::count());
    }
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=ModuleFolderMultiUploadTest`
Expected: FAIL — properti `fileUploads` belum ada; validasi dan pembuatan multi-dokumen belum ada.

- [ ] **Step 3: Implementasikan properti, validasi, dan pembuatan multi-dokumen di `ModuleFolderManager`**

Tambahkan properti:

```php
public array $fileUploads = [];
```

Di `resetDocumentForm()`: pastikan `$this->fileUpload = null;` dan tambah `$this->fileUploads = [];`.

Di `saveDocument()` (sebelum validasi):
- Tentukan berkas:

```php
$files = [];
if ($document) {
    if ($this->fileUpload) {
        $files = [$this->fileUpload];
    }
} else {
    $files = array_values($this->fileUploads);
    if ($files === [] && $this->fileUpload) {
        // Kompatibilitas pemanggilan lama/test yang memakai properti fileUpload tunggal.
        $files = [$this->fileUpload];
    }
}
$isMulti = count($files) > 1;

if (blank($this->documentTitle) && count($files) === 1) {
    $this->documentTitle = pathinfo($files[0]->getClientOriginalName(), PATHINFO_FILENAME);
}
```

- Aturan validasi: `'documentTitle' => ($isMulti ? 'nullable' : 'required').'|string|max:255'`; tambah `'fileUploads' => ['nullable', 'array', 'max:20']` dan `'fileUploads.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip', 'max:25600']`; pertahankan aturan `fileUpload` tunggal (`nullable|file|mimes:...|max:25600`).
- Setelah validasi dasar + validasi JP: ganti pengecekan berkas/tautan menjadi:

```php
$hasExistingFile = $document?->file_id !== null;
if ($files === [] && blank($this->externalUrl) && ! $hasExistingFile) {
    $this->addError($document ? 'fileUpload' : 'fileUploads', 'Unggah minimal satu berkas atau isi tautan eksternal.');

    return;
}

if ($isMulti && filled($this->externalUrl)) {
    $this->addError('externalUrl', 'Tautan eksternal hanya dapat dipakai untuk satu dokumen.');

    return;
}
```

- Helper judul otomatis:

```php
private function autoDocumentTitle(UploadedFile $file): string
{
    $name = trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

    return mb_substr($name !== '' ? $name : 'Dokumen', 0, 255);
}
```

- Untuk mode edit (`$document !== null`): pertahankan alur sekarang (satu berkas via `StoreFile`, update dokumen, sync entri dalam transaksi, hapus file lama setelah transaksi).
- Untuk mode tambah (`$document === null`):
  - Jika `$files === []` (tautan eksternal): buat satu `ModuleDocument` seperti sekarang (judul manual wajib), panggil `syncDocumentJpEntries`, dalam transaksi.
  - Jika ada berkas: dalam `DB::transaction`, loop setiap `$file`:
    - `StoreFile` (directory `module-documents/'.$this->moduleKey`, source module, label folder).
    - Judul: `$isMulti ? $this->autoDocumentTitle($file) : trim($this->documentTitle)`.
    - `ModuleDocument::create` dengan `module_folder_id`, judul, `description`, `external_url` (`$isMulti ? null : ($this->externalUrl ?: null)`), `file_id`, `created_by`, `...$tags`.
    - `$this->syncDocumentJpEntries($savedDoc)`.
  - Bungkus dengan `try/catch (\Throwable $exception)`: bila gagal setelah ada berkas yang di-`StoreFile`, hapus berkas fisik yang sudah tersimpan (`Storage::disk($stored->storage_disk)->delete($stored->storage_path)`), lalu rethrow agar transaksi rollback.
  - Setelah loop selesai: `resetPage`, `closeDocumentModal`, dispatch toast seperti sekarang.

- [ ] **Step 4: Perbarui view modal upload/edit**

Di `resources/views/livewire/portal/shared/module-folder-manager.blade.php` pada blok input berkas dokumen:
- Jika `$editingDocumentId` terisi (mode edit): tetap input `type="file" wire:model="fileUpload"` dengan label seperti sekarang ("Ganti Berkas Dokumen ...").
- Jika mode tambah: ganti menjadi:

```blade
<label class="mb-1 block text-xs font-semibold text-ink-700">Pilih Berkas Dokumen (bisa lebih dari satu; PDF, Word, Excel, PPT, Gambar, ZIP — Maks. 25 MB per berkas)</label>
<input
  type="file"
  multiple
  wire:model="fileUploads"
  class="w-full rounded-xl border border-border-300 bg-surface-100/50 px-3 py-2 text-sm text-ink-800 file:mr-3 file:rounded-lg file:border-0 file:bg-bps-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-bps-blue-700"
/>
<div wire:loading wire:target="fileUploads" class="mt-1 text-xs font-medium text-bps-blue-600">Mengunggah berkas...</div>
<p class="mt-1 text-xs text-ink-500">Bisa pilih beberapa berkas sekaligus; judul tiap dokumen otomatis dari nama berkas.</p>
@error('fileUploads') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
@error('fileUploads.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
```

- Perbarui keterangan label Judul Dokumen menjadi: `Judul Dokumen <span class="font-normal text-ink-400">(otomatis dari nama berkas bila dikosongkan; diabaikan saat lebih dari satu berkas)</span>`.

- [ ] **Step 5: Jalankan test Task 1 dan seluruh test folder/monitoring terkait**

Run: `php artisan test --filter="ModuleFolderMultiUploadTest|ModuleFolderFacetedTest|ModuleFolderManagerTest|MonitoringDocumentTaggingTest|MonitoringDocumentJpTest"`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Portal/Shared/ModuleFolderManager.php resources/views/livewire/portal/shared/module-folder-manager.blade.php tests/Feature/ModuleFolderMultiUploadTest.php
git commit -m "feat: izinkan upload banyak berkas ke satu folder dokumen"
```

---

### Task 2: Regresi, dokumentasi PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambah bagian 9.25 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Livewire/Portal/Shared/ModuleFolderManager.php tests/Feature/ModuleFolderMultiUploadTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah `### 9.25 Upload Banyak Berkas ke Satu Folder Dokumen (Aditif — Desember 2026)`: mode tambah dokumen menerima hingga 20 berkas sekaligus (maks 25 MB per berkas); setiap berkas menjadi satu dokumen dengan judul otomatis dari nama berkas; metadata bersama (folder, keterangan, pegawai/tahun/bulan, Jumlah JP) berlaku untuk semua; folder JP membuat entri `MonitoringEntry` tertaut per dokumen; judul manual dipakai untuk satu berkas/tautan; tautan eksternal tidak dapat digabung multi-berkas; mode edit tetap satu berkas; tanpa skema/route/library baru.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-upload-banyak-berkas-folder-design.md docs/superpowers/plans/2026-12-16-upload-banyak-berkas-folder.md
git commit -m "docs: catat upload banyak berkas ke satu folder"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
