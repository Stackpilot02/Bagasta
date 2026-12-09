# Pusat Berkas: Pratinjau, Tautan, dan Arsip Terpadu — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memberi setiap berkas unggahan kemampuan pratinjau, tautan salin, dan pengelompokan otomatis ke satu daftar "Semua Berkas" di menu Arsip.

**Architecture:** Metadata asal berkas disimpan langsung di tabel `files` (`source_module`, `source_label`, `visibility`, `external_url`). Semua titik unggah memakai satu action `StoreFile` agar metadata konsisten. Pratinjau dilayani satu controller dengan whitelist MIME. UI memakai satu komponen aksi berkas + modal global, lalu satu komponen Livewire `FileLibrary` untuk daftar terpadu di tab ketiga Arsip.

**Tech Stack:** PHP 8.3+, Laravel 13, Livewire 4, Alpine.js, PHPUnit 12 (SQLite in-memory), Tailwind CSS 4 + Vite.

**Spec:** `docs/superpowers/specs/2026-12-09-pusat-berkas-preview-link-design.md`

## Global Constraints

- Semua komentar kode, pesan commit, dan dokumentasi memakai **Bahasa Indonesia**.
- Jangan menambah dependency baru; jangan mengubah `composer.json`/`package.json`.
- Jangan hardcode kredensial/secret.
- Kompatibel PHP 8.3 (lokal) dan 8.4 (produksi), tanpa `proc_open`/`exec`/`symlink` di server.
- Test memakai `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`; jalankan `php artisan test`.
- Perubahan dokumentasi bersifat aditif; jangan menghapus isi lama.
- Fitur ini berisiko (menyentuh 8 modul) → kerjakan di branch `feat/pusat-berkas`, push branch, buat PR. **Jangan push ke `main`.**
- Berkas `restricted` = asal modul `kepegawaian`; hanya Super Admin atau pemegang `pegawai.manage`.
- Tautan yang disalin adalah tautan internal `files.preview` (wajib login).
- Pratinjau hanya `application/pdf`, `image/jpeg`, `image/png`, `image/gif`, `image/webp`.

## Review Focus

- Pegawai biasa membuka URL `files/{id}/preview` milik berkas Kepegawaian → harus `403`, bukan bocor.
- Berkas DOCX/XLSX dibuka lewat pratinjau → `415`; UI hanya menawarkan unduh, bukan iframe kosong.
- Nama berkas mengandung tanda kutip, spasi ganda, atau karakter non-ASCII → header `Content-Disposition` tetap valid dan tidak error 500.
- Filter tanggal dengan `date_from` > `date_to` → daftar kosong wajar, bukan exception.
- Nilai `sourceModule` tak dikenal dari query string manual → daftar kosong/abaikan, bukan error 500.

---

### Task 1: Metadata asal berkas dan aturan visibilitas

**Files:**
- Create: `database/migrations/2026_12_09_000001_add_source_metadata_to_files_table.php`
- Create: `app/Domain/Shared/Support/FileSource.php`
- Create: `app/Domain/Shared/Actions/StoreFile.php`
- Create: `app/Console/Commands/BackfillFileSources.php`
- Modify: `app/Livewire/Portal/Archive/ArchiveIndex.php`
- Modify: `app/Livewire/Portal/Correspondence/CorrespondenceIndex.php:258-272`
- Modify: `app/Livewire/Portal/DocumentCenter/DocumentCenterIndex.php:87-100`
- Modify: `app/Livewire/Portal/Employee/EmployeeDirectory.php:375-386`
- Modify: `app/Livewire/Portal/Finance/FinanceDashboard.php:126-139`
- Modify: `app/Livewire/Portal/PlanningLegal/PlanningLegalIndex.php:108-120`
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php:303-315`
- Modify: `app/Domain/Performance/Actions/SavePerformanceEntryAction.php:91-110`
- Test: `tests/Feature/FileSourceTest.php`
- Test: `tests/Feature/FileSourceBackfillTest.php`
- Test: `tests/Feature/ArchiveManagementTest.php` (tambahan asersi)

**Interfaces:**
- Produces: `FileSource::LABELS`, `FileSource::RESTRICTED`, `FileSource::labelFor(string $module, ?string $detail = null): string`, `FileSource::visibilityFor(string $module): string`, `FileSource::isPreviewable(string $mime): bool`, `FileSource::canView(?Authenticatable $user, File $file): bool`.
- Produces: `StoreFile::handle(UploadedFile $upload, string $directory, string $sourceModule, ?string $sourceLabel = null, ?string $externalUrl = null, ?int $uploadedBy = null): File`.
- Produces: perintah artisan `files:backfill-source`.

- [ ] **Step 1: Tulis test yang gagal untuk `FileSource` dan backfill**

```php
<?php // tests/Feature/FileSourceTest.php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Support\FileSource;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileSourceTest extends TestCase
{
    use RefreshDatabase;

    private function file(array $overrides = []): File
    {
        $uploader = User::factory()->create();

        return File::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'dokumen.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/dokumen.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $uploader->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ], $overrides));
    }

    private function userDengan(string $role): User
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_berkas_internal_bisa_dilihat_pegawai_biasa(): void
    {
        $pegawai = $this->userDengan('Pegawai');

        $this->assertTrue(FileSource::canView($pegawai, $this->file()));
    }

    public function test_berkas_kepegawaian_hanya_untuk_super_admin_dan_admin_kepegawaian(): void
    {
        $berkas = $this->file(['source_module' => 'kepegawaian', 'visibility' => 'restricted']);

        $this->assertFalse(FileSource::canView($this->userDengan('Pegawai'), $berkas));
        $this->assertFalse(FileSource::canView($this->userDengan('Pimpinan'), $berkas));
        $this->assertTrue(FileSource::canView($this->userDengan('Super Admin'), $berkas));
        $this->assertTrue(FileSource::canView($this->userDengan('Admin Kepegawaian'), $berkas));
    }

    public function test_hanya_pdf_dan_gambar_yang_bisa_dipratinjau(): void
    {
        $this->assertTrue(FileSource::isPreviewable('application/pdf'));
        $this->assertTrue(FileSource::isPreviewable('image/png'));
        $this->assertFalse(FileSource::isPreviewable('application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
        $this->assertFalse(FileSource::isPreviewable('application/zip'));
    }
}
```

```php
<?php // tests/Feature/FileSourceBackfillTest.php

namespace Tests\Feature;

use App\Domain\Archive\Models\Archive;
use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileSourceBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_perintah_mengisi_asal_berkas_dari_relasi(): void
    {
        $user = User::factory()->create();
        $kategori = ArchiveCategory::create(['code' => 'UMUM', 'name' => 'Umum']);
        $pegawai = Employee::create(['nip' => '199001012020011001', 'name' => 'Uji', 'employment_status' => 'PNS', 'is_active' => true]);

        $arsipFile = $this->file($user);
        $arsip = Archive::create([
            'archive_category_id' => $kategori->id,
            'title' => 'Arsip Uji',
            'file_id' => $arsipFile->id,
            'created_by' => $user->id,
        ]);

        $pegawaiFile = $this->file($user);
        EmployeeDocument::create([
            'employee_id' => $pegawai->id,
            'document_type' => 'SK',
            'file_id' => $pegawaiFile->id,
        ]);

        $this->artisan('files:backfill-source')->assertExitCode(0);

        $this->assertSame('arsip', $arsipFile->fresh()->source_module);
        $this->assertSame('Arsip › Umum', $arsipFile->fresh()->source_label);
        $this->assertSame('kepegawaian', $pegawaiFile->fresh()->source_module);
        $this->assertSame('restricted', $pegawaiFile->fresh()->visibility);
        $this->assertSame('kepegawaian', $arsip->fresh()->file->source_module);
    }

    public function test_perintah_aman_dijalankan_dua_kali(): void
    {
        $user = User::factory()->create();
        $file = $this->file($user);

        $this->artisan('files:backfill-source')->assertExitCode(0);
        $this->artisan('files:backfill-source')->assertExitCode(0);

        $this->assertNull($file->fresh()->source_module);
    }

    private function file(User $user): File
    {
        return File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'uji.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/uji.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $user->id,
        ]);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="FileSourceTest|FileSourceBackfillTest"`
Expected: FAIL — class `FileSource` / perintah belum ada.

- [ ] **Step 3: Buat migrasi**

`database/migrations/2026_12_09_000001_add_source_metadata_to_files_table.php`:

```php
Schema::table('files', function (Blueprint $table) {
    $table->string('source_module', 50)->nullable()->after('size_bytes')->index();
    $table->string('source_label', 255)->nullable()->after('source_module');
    $table->string('visibility', 20)->default('internal')->after('source_label')->index();
    $table->string('external_url', 500)->nullable()->after('visibility');
});

// down(): dropColumn([...]) keempat kolom
```

- [ ] **Step 4: Buat `FileSource`**

`app/Domain/Shared/Support/FileSource.php` — `final class` dengan konstanta `LABELS`, `RESTRICTED = ['kepegawaian']`, dan method:

- `labelFor(string $module, ?string $detail = null): string` → `"<label> › <detail>"` bila detail terisi, selain itu label modul; modul tak dikenal → `'Lainnya'`.
- `visibilityFor(string $module): string` → `'restricted'` bila ada di `RESTRICTED`, selain itu `'internal'`.
- `isPreviewable(string $mime): bool` → `in_array($mime, ['application/pdf','image/jpeg','image/png','image/gif','image/webp'], true)`.
- `canView(?Authenticatable $user, File $file): bool` → `false` bila bukan `User`; `true` bila `$file->visibility !== 'restricted'`; selain itu `$user->hasRole('Super Admin') || $user->hasPermissionTo('pegawai.manage')`.

`LABELS` berisi: `arsip`, `persuratan`, `pusat-dokumen`, `kepegawaian`, `keuangan`, `perencanaan_hukum`, `kinerja`, `bmn`, `perlengkapan`, `dokumentasi`, `pengumuman`, `lainnya` sesuai tabel spec §5.

- [ ] **Step 5: Buat action `StoreFile`**

`app/Domain/Shared/Actions/StoreFile.php` — method `handle(...)` sesuai Interfaces. Implementasi: `$upload->store($directory, 'local')`, lalu `File::create` dengan `uuid`, nama asli, disk `local`, path, mime fallback `application/octet-stream`, ekstensi lowercase, ukuran, `uploaded_by` (parameter atau `auth()->id()`), `source_module`, `source_label` (fallback `FileSource::labelFor($sourceModule)`), `visibility` (`FileSource::visibilityFor`), `external_url`.

- [ ] **Step 6: Ganti 8 titik `File::create` dengan `StoreFile`**

Gunakan tabel ini; parameter `$sourceLabel` memakai `FileSource::labelFor(...)`:

| Berkas | Module | Label detail | Disk directory |
|---|---|---|---|
| `ArchiveIndex::save` | `arsip` | nama kategori dari `ArchiveCategory::find($this->formCategoryId)?->name` | `archives` |
| `CorrespondenceIndex::save` | `persuratan` | `strtoupper($this->activeTab)` | `letters` |
| `DocumentCenterIndex::save` | `pusat-dokumen` | `'Template'` | `document-templates` |
| `EmployeeDirectory::saveDocument` | `kepegawaian` | `'Dokumen Pegawai'` | `employee-documents` |
| `FinanceDashboard::submitRevision` | `keuangan` | `'Revisi Anggaran'` | `budget-revisions` |
| `PlanningLegalIndex::save` | `perencanaan_hukum` | `'Dokumen Hukum'` | `legal-documents` |
| `ModuleFolderManager::saveDocument` | `$this->moduleKey` | jalur folder dari `ModuleFolder::find($this->targetFolderId)` (nama folder; sertakan induk bila ada) | `module-documents/'.$this->moduleKey` |
| `SavePerformanceEntryAction` | `kinerja` | `'Bukti Dukung'` | `performance-evidence` |

Untuk `ModuleFolderManager`, tambahkan helper privat `folderLabel(int $folderId): string` yang menelusuri `parent_id` dan mengembalikan `"Induk / Anak"`.

- [ ] **Step 7: Buat perintah backfill**

`app/Console/Commands/BackfillFileSources.php`, signature `files:backfill-source`, deskripsi Indonesia. Implementasi:

1. Arsip: `Archive::with('file','category')` → `arsip`, label `FileSource::labelFor('arsip', $category?->name)`.
2. Dokumen pegawai: `EmployeeDocument::with('file')` → `kepegawaian`, `restricted`.
3. Bukti kinerja: `PerformanceEvidence::with('file')`.
4. Revisi anggaran: `BudgetRevision::with('documentFile')` → `keuangan`.
5. Dokumen hukum: `LegalDocument::with('file')` → `perencanaan_hukum`.
6. Surat: `IncomingLetter`, `OutgoingLetter`, `SkLetter`, `BastLetter`, `SpdLetter`, `DutyLetter` → `persuratan` dengan label jenis masing-masing.
7. Template dokumen: `DocumentTemplate::with('templateFile')` → `pusat-dokumen`.
8. Dokumen modul: `ModuleDocument::with('file','folder')` → module key + jalur folder via helper rekursif.
9. Hanya mengisi berkas dengan `source_module` null (`->whereNull('source_module')`), lalu `->info("{$count} berkas diperbarui.")`.

- [ ] **Step 8: Tambah asersi metadata di `ArchiveManagementTest`**

Pada test `test_manager_can_edit_archive_and_replace_file`, setelah `assertDatabaseHas` tambahkan:

```php
$fileBaru = $this->archive->fresh()->file;
$this->assertSame('arsip', $fileBaru->source_module);
$this->assertSame('Arsip › Umum', $fileBaru->source_label);
$this->assertSame('internal', $fileBaru->visibility);
```

Pada `EmployeeDocumentTest`, tambahkan asersi pada dokumen yang dibuat: `source_module === 'kepegawaian'` dan `visibility === 'restricted'` (gunakan test unggah dokumen yang sudah ada).

- [ ] **Step 9: Jalankan test terkait**

Run: `php artisan test --filter="FileSourceTest|FileSourceBackfillTest|ArchiveManagementTest|EmployeeDocumentTest"`
Expected: PASS semua.

- [ ] **Step 10: Commit**

```bash
git checkout -b feat/pusat-berkas
git add database/migrations app/Domain/Shared app/Console/Commands app/Livewire app/Domain/Performance tests
git commit -m "feat: tambah metadata asal dan visibilitas berkas"
```

---

### Task 2: Endpoint pratinjau berkas

**Files:**
- Modify: `app/Http/Controllers/FileDownloadController.php`
- Modify: `routes/web.php:58-59`
- Test: `tests/Feature/FilePreviewTest.php`

**Interfaces:**
- Consumes: `FileSource::canView()`, `FileSource::isPreviewable()` dari Task 1.
- Produces: route `files.preview` (`GET files/{file}/preview`), method `FileDownloadController::preview(File $file): BinaryFileResponse`.

- [ ] **Step 1: Tulis test yang gagal**

```php
<?php // tests/Feature/FilePreviewTest.php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FilePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_pdf_ditampilkan_inline(): void
    {
        $user = $this->user('Pegawai');
        $file = $this->file('application/pdf', 'pdf');

        $response = $this->actingAs($user)->get(route('files.preview', $file));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_berkas_word_ditolak_415(): void
    {
        $user = $this->user('Pegawai');
        $file = $this->file('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx');

        $this->actingAs($user)->get(route('files.preview', $file))->assertStatus(415);
    }

    public function test_berkas_kepegawaian_ditolak_untuk_pegawai_biasa(): void
    {
        $file = $this->file('application/pdf', 'pdf', [
            'source_module' => 'kepegawaian',
            'visibility' => 'restricted',
        ]);

        $this->actingAs($this->user('Pegawai'))->get(route('files.preview', $file))->assertForbidden();
        $this->actingAs($this->user('Super Admin'))->get(route('files.preview', $file))->assertOk();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $file = $this->file('application/pdf', 'pdf');

        $this->get(route('files.preview', $file))->assertRedirect(route('login'));
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function file(string $mime, string $extension, array $overrides = []): File
    {
        $uploader = User::factory()->create();
        Storage::disk('local')->put('uji/berkas.'.$extension, '%PDF-1.4 dummy');

        return File::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'berkas "uji" café.'.$extension,
            'storage_disk' => 'local',
            'storage_path' => 'uji/berkas.'.$extension,
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => 12,
            'uploaded_by' => $uploader->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ], $overrides));
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FilePreviewTest`
Expected: FAIL — route `files.preview` belum terdaftar.

- [ ] **Step 3: Tambah method `preview` dan route**

`FileDownloadController::preview`:

1. `abort_unless(FileSource::canView(auth()->user(), $file), 403, 'Akses ditolak.');`
2. `abort_unless(Storage::disk($file->storage_disk)->exists($file->storage_path), 404, 'File tidak ditemukan.');`
3. `abort_unless(FileSource::isPreviewable($file->mime_type), 415, 'Jenis berkas ini tidak dapat dipratinjau.');`
4. `$nama = str_replace(['"', "\r", "\n"], ['', '', ''], $file->original_name);`
5. `return response()->file(Storage::disk($file->storage_disk)->path($file->storage_path), ['Content-Type' => $file->mime_type, 'Content-Disposition' => 'inline; filename="'.$nama.'"', 'X-Content-Type-Options' => 'nosniff']);`

Di `routes/web.php`, tepat setelah route unduh:

```php
Route::get('files/{file}/preview', [FileDownloadController::class, 'preview'])->name('files.preview');
```

`download()` juga memakai `FileSource::canView()` menggantikan cek `file.download` tunggal, agar berkas `restricted` tidak bisa diunduh pegawai biasa.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test --filter=FilePreviewTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/FileDownloadController.php routes/web.php tests/Feature/FilePreviewTest.php
git commit -m "feat: endpoint pratinjau berkas pdf dan gambar"
```

---

### Task 3: Komponen aksi berkas dan modal pratinjau global

**Files:**
- Create: `resources/views/components/portal/file-actions.blade.php`
- Create: `resources/views/components/portal/file-preview-modal.blade.php`
- Modify: `resources/views/components/layouts/portal.blade.php:369-372`
- Modify: `resources/css/app.css` (tambah aturan `[x-cloak]`)
- Modify: `resources/views/livewire/portal/archive/archive-index.blade.php:65-84`
- Modify: `resources/views/livewire/portal/correspondence/correspondence-index.blade.php:286-294`
- Modify: `resources/views/livewire/portal/employee/employee-directory.blade.php:508-513`
- Modify: `resources/views/livewire/portal/finance/finance-dashboard.blade.php:229-237`
- Modify: `resources/views/livewire/portal/planning-legal/planning-legal-index.blade.php:67-79`
- Modify: `resources/views/livewire/portal/shared/module-folder-manager.blade.php:234-256`
- Modify: `resources/views/livewire/portal/performance/performance-index.blade.php:368-371`
- Modify: `resources/views/livewire/portal/document-center/document-center-index.blade.php:60-75`
- Test: `tests/Feature/FileActionsComponentTest.php`

**Interfaces:**
- Consumes: `FileSource::isPreviewable()`, route `files.preview`.
- Produces: komponen `x-portal.file-actions` dengan props `file`, `downloadUrl` (opsional), `previewUrl` (opsional), `ukuran` (opsional, default `sm`).

- [ ] **Step 1: Tulis test render komponen**

```php
<?php // tests/Feature/FileActionsComponentTest.php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileActionsComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_komponen_menampilkan_pratinjau_unduh_dan_salin_tautan(): void
    {
        $user = User::factory()->create();
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'berkas.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/berkas.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $user->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ]);

        $html = $this->blade('<x-portal.file-actions :file="$file" />', ['file' => $file]);

        $html->assertSee(route('files.preview', $file), false);
        $html->assertSee(route('files.download', $file), false);
        $html->assertSee('file-preview', false);
        $html->assertSee('Salin', false);
    }

    public function test_berkas_non_pratinjau_tidak_menampilkan_tombol_mata(): void
    {
        $user = User::factory()->create();
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'berkas.docx',
            'storage_disk' => 'local',
            'storage_path' => 'uji/berkas.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'extension' => 'docx',
            'size_bytes' => 10,
            'uploaded_by' => $user->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ]);

        $html = $this->blade('<x-portal.file-actions :file="$file" />', ['file' => $file]);

        $html->assertDontSee('file-preview', false);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FileActionsComponentTest`
Expected: FAIL — view komponen belum ada.

- [ ] **Step 3: Buat `file-actions.blade.php`**

Tombol berurutan: mata (hanya bila `FileSource::isPreviewable($file->mime_type)`), unduh, salin tautan. Ikon memakai `<x-heroicon-o-eye>`, `<x-heroicon-o-arrow-down-tray>`, `<x-heroicon-o-link>`. Tombol mata:

```blade
<button type="button"
  onclick="window.dispatchEvent(new CustomEvent('file-preview', { detail: { url: @js($previewUrl), mime: @js($file->mime_type), name: @js($file->original_name) } }))"
  title="Pratinjau" ...>
```

Tombol salin:

```blade
<button type="button" title="Salin tautan"
  x-data="{ copied: false }"
  x-on:click="navigator.clipboard.writeText(@js($linkUrl)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
  ...>
  <span x-show="!copied">Salin</span><span x-show="copied" x-cloak>Tersalin</span>
</button>
```

`$linkUrl = $previewUrl ?? $downloadUrl ?? route('files.download', $file)`. `$downloadUrl` default `route('files.download', $file)`; `$previewUrl` default `route('files.preview', $file)`.

- [ ] **Step 4: Buat modal global dan pasang di layout**

`file-preview-modal.blade.php`: `x-data="{ open: false, url: '', mime: '', name: '' }"`, listener `x-on:file-preview.window`, panel `x-show="open"` `x-cloak`, tutup via `@click.self`, tombol X, dan `@keydown.escape.window`. Isi: `<iframe>` bila `mime === 'application/pdf'`, `<img>` bila `mime.startsWith('image/')`, selain itu teks. Tautan unduh di footer.

Pasang `<x-portal.file-preview-modal />` di `portal.blade.php` tepat sebelum `@livewireScripts`.

Tambahkan di `resources/css/app.css`:

```css
[x-cloak] { display: none !important; }
```

- [ ] **Step 5: Ganti tautan unduh di 8 tampilan dengan komponen**

| View | Pengganti |
|---|---|
| `archive-index` | `<x-portal.file-actions :file="$arc->file" />` di dalam `@if($arc->file)` |
| `correspondence-index` | `<x-portal.file-actions :file="$row->file" />` |
| `employee-directory` | `<x-portal.file-actions :file="$document->file" />` |
| `finance-dashboard` | `<x-portal.file-actions :file="$revision->documentFile" />` |
| `planning-legal-index` | `<x-portal.file-actions :file="$doc->file" />` |
| `module-folder-manager` | `<x-portal.file-actions :file="$doc->file" :download-url="route('module-documents.download', $doc)" />` |
| `performance-index` (hanya cabang file) | `<x-portal.file-actions :file="$evidence->file" :download-url="route('performance.evidence.download', $evidence->id)" />` |
| `document-center-index` | `<x-portal.file-actions :file="$tpl->templateFile" :download-url="route('document-center.download', $tpl)" />` |

Pertahankan tombol "Buka Tautan" eksternal yang sudah ada; hanya ganti tombol unduh.

- [ ] **Step 6: Jalankan test komponen dan regresi tampilan**

Run: `php artisan test --filter="FileActionsComponentTest|ArchiveManagementTest|CorrespondenceTest|DocumentCenterTest|FinanceModuleTest|PlanningLegalTest|ModuleFolderManagerTest|PerformanceModuleTest|EmployeeDocumentTest"`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add resources/views resources/css/app.css tests/Feature/FileActionsComponentTest.php
git commit -m "feat: aksi pratinjau, unduh, dan salin tautan pada berkas"
```

---

### Task 4: Isian tautan dokumen pada formulir unggah

**Files:**
- Modify: `app/Livewire/Portal/Archive/ArchiveIndex.php`
- Modify: `resources/views/livewire/portal/archive/archive-index.blade.php:134-139`
- Modify: `app/Livewire/Portal/Correspondence/CorrespondenceIndex.php` (properti, validasi, penyimpanan)
- Modify: `resources/views/livewire/portal/correspondence/correspondence-index.blade.php` (form unggah)
- Modify: `app/Livewire/Portal/Employee/EmployeeDirectory.php` (properti `documentExternalUrl`, validasi, penyimpanan)
- Modify: `resources/views/livewire/portal/employee/employee-directory.blade.php:524-560`
- Modify: `app/Livewire/Portal/Finance/FinanceDashboard.php` (properti `revisionExternalUrl`)
- Modify: `resources/views/livewire/portal/finance/finance-dashboard.blade.php` (form revisi)
- Modify: `app/Livewire/Portal/PlanningLegal/PlanningLegalIndex.php` (properti `externalUrl`)
- Modify: `resources/views/livewire/portal/planning-legal/planning-legal-index.blade.php` (form)
- Modify: `app/Livewire/Portal/DocumentCenter/DocumentCenterIndex.php` (set `external_url` pada `files` saat unggah)
- Modify: `app/Livewire/Portal/Shared/ModuleFolderManager.php` (set `external_url` pada `files` saat unggah)
- Test: `tests/Feature/ArchiveManagementTest.php` (2 test baru)

**Interfaces:**
- Consumes: `StoreFile::handle(..., ?string $externalUrl = null, ...)` dari Task 1.
- Produces: properti publik `externalUrl`/`documentExternalUrl`/`revisionExternalUrl` pada komponen terkait; nilai tersimpan di `files.external_url`.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan ke `ArchiveManagementTest`:

```php
public function test_tautan_dokumen_tersimpan_pada_berkas(): void
{
    Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
        ->call('openCreate')
        ->set('formCategoryId', $this->category->id)
        ->set('title', 'Arsip Bertautan')
        ->set('externalUrl', 'https://example.test/dokumen')
        ->set('fileUpload', UploadedFile::fake()->create('tautan.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();

    $arsip = Archive::query()->where('title', 'Arsip Bertautan')->firstOrFail();
    $this->assertSame('https://example.test/dokumen', $arsip->file->external_url);
}

public function test_tautan_dokumen_harus_url_valid(): void
{
    Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
        ->call('openCreate')
        ->set('formCategoryId', $this->category->id)
        ->set('title', 'Arsip Salah Tautan')
        ->set('externalUrl', 'bukan-url')
        ->set('fileUpload', UploadedFile::fake()->create('tautan.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('externalUrl');

    $this->assertDatabaseMissing('archives', ['title' => 'Arsip Salah Tautan']);
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="test_tautan_dokumen"`
Expected: FAIL — properti `externalUrl` tidak dikenal.

- [ ] **Step 3: Tambah properti, validasi, dan penyimpanan**

Pola untuk setiap komponen:

1. Properti publik nullable string.
2. Aturan validasi `'nullable|url:http,https|max:500'`.
3. Reset properti di method reset form.
4. Isi ulang properti saat edit (bila form mendukung edit).
5. Setelah record tersimpan dan berkas terhubung, `$file->update(['external_url' => $nilai ?: null]);`.

Untuk `DocumentCenterIndex` dan `ModuleFolderManager` yang sudah punya `externalUrl` (disimpan di tabel masing-masing), cukup tambahkan `external_url` pada `StoreFile` saat berkas diunggah agar tautan juga tercatat di `files`.

- [ ] **Step 4: Tambah input di formulir**

Sisipkan tepat sebelum input file pada setiap formulir:

```blade
<div>
  <label class="block text-xs font-medium text-ink-500">Tautan Dokumen (opsional)</label>
  <input type="url" wire:model="externalUrl" placeholder="https://..." class="w-full rounded-lg border border-border-200 px-3 py-2 text-sm" />
  @error('externalUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>
```

Ganti `externalUrl` menjadi `documentExternalUrl` / `revisionExternalUrl` sesuai properti komponen.

- [ ] **Step 5: Jalankan test**

Run: `php artisan test --filter="ArchiveManagementTest|CorrespondenceTest|DocumentCenterTest|FinanceModuleTest|PlanningLegalTest|ModuleFolderManagerTest|EmployeeDocumentTest"`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire resources/views tests/Feature
git commit -m "feat: isian tautan dokumen pada formulir unggah"
```

---

### Task 5: Tab Semua Berkas di menu Arsip

**Files:**
- Create: `app/Livewire/Portal/Archive/FileLibrary.php`
- Create: `resources/views/livewire/portal/archive/file-library.blade.php`
- Modify: `resources/views/components/portal/module-tabs.blade.php`
- Modify: `resources/views/livewire/portal/archive/archive-index.blade.php:1` dan penutupnya
- Test: `tests/Feature/FileLibraryTest.php`

**Interfaces:**
- Consumes: kolom `files.source_module`, `source_label`, `visibility`, `external_url`; `FileSource::LABELS`, `FileSource::canView()`; komponen `x-portal.file-actions`.
- Produces: komponen Livewire `App\Livewire\Portal\Archive\FileLibrary`; prop baru `extraLabel` + slot `extra` pada `x-portal.module-tabs`.

- [ ] **Step 1: Tulis test yang gagal**

```php
<?php // tests/Feature/FileLibraryTest.php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Livewire\Portal\Archive\FileLibrary;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class FileLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_pegawai_biasa_tidak_melihat_berkas_kepegawaian(): void
    {
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');
        $this->file('kepegawaian', 'restricted', 'SK Rahasia.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertDontSee('SK Rahasia.pdf');
    }

    public function test_super_admin_melihat_semua_berkas(): void
    {
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');
        $this->file('kepegawaian', 'restricted', 'SK Rahasia.pdf');

        Livewire::actingAs($this->user('Super Admin'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertSee('SK Rahasia.pdf');
    }

    public function test_filter_asal_menu_dan_tanggal_bekerja(): void
    {
        $this->file('arsip', 'internal', 'Lama.pdf', now()->subDays(10));
        $this->file('keuangan', 'internal', 'Baru.pdf', now());

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('sourceModule', 'keuangan')
            ->assertSee('Baru.pdf')
            ->assertDontSee('Lama.pdf')
            ->set('sourceModule', '')
            ->set('dateFrom', now()->subDays(2)->toDateString())
            ->assertSee('Baru.pdf')
            ->assertDontSee('Lama.pdf');
    }

    public function test_rentang_tanggal_terbalik_tidak_error(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('dateFrom', '2026-12-31')
            ->set('dateTo', '2026-01-01')
            ->assertOk()
            ->assertDontSee('Dokumen.pdf');
    }

    public function test_asal_menu_tak_dikenal_tidak_error(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('sourceModule', 'tidak-ada')
            ->assertOk()
            ->assertDontSee('Dokumen.pdf');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function file(string $module, string $visibility, string $name, $updatedAt = null): File
    {
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $name,
            'storage_disk' => 'local',
            'storage_path' => 'uji/'.$name,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => User::factory()->create()->id,
            'source_module' => $module,
            'source_label' => ucfirst($module).' › Uji',
            'visibility' => $visibility,
        ]);

        if ($updatedAt) {
            $file->timestamps = false;
            $file->forceFill(['updated_at' => $updatedAt])->save();
        }

        return $file;
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FileLibraryTest`
Expected: FAIL — class `FileLibrary` belum ada.

- [ ] **Step 3: Buat `FileLibrary`**

Properti publik: `search`, `sourceModule`, `dateFrom`, `dateTo`, `sort = 'desc'`, `perPage = 15`; `protected $queryString` untuk kelimanya. `mount()` hanya `Gate::allowIf(auth()->user()->hasPermissionTo('arsip.view'))`.

`getFilesProperty()`:

```php
File::query()
    ->with('uploader')
    ->whereNotNull('source_module')
    ->when($this->search !== '', fn ($q) => $q->where('original_name', 'like', '%'.$this->search.'%'))
    ->when($this->sourceModule !== '', fn ($q) => $q->where('source_module', $this->sourceModule))
    ->when($this->dateFrom, fn ($q) => $q->whereDate('updated_at', '>=', $this->dateFrom))
    ->when($this->dateTo, fn ($q) => $q->whereDate('updated_at', '<=', $this->dateTo))
    ->when(
        ! auth()->user()->hasRole('Super Admin') && ! auth()->user()->hasPermissionTo('pegawai.manage'),
        fn ($q) => $q->where('visibility', '!=', 'restricted')
    )
    ->orderBy('updated_at', $this->sort === 'asc' ? 'asc' : 'desc')
    ->paginate($this->perPage);
```

Reset halaman saat filter berubah: `updatedSearch()`, `updatedSourceModule()`, `updatedDateFrom()`, `updatedDateTo()`, `updatedPerPage()` memanggil `$this->resetPage()`.

- [ ] **Step 4: Buat view `file-library.blade.php`**

Filter bar: input cari, select asal menu (`FileSource::LABELS`), `input type="date"` untuk `dateFrom`/`dateTo`, select urutan (Terbaru/Terlama), select per halaman. Tabel: Nama Berkas, Asal, Pengunggah, Ukuran (KB), Diubah, Aksi (`<x-portal.file-actions :file="$file" />`). Kosong → "Belum ada berkas." Paginasi di bawah.

- [ ] **Step 5: Dukung tab ketiga di `module-tabs`**

Ubah props menjadi `@props(['moduleKey', 'mainLabel' => 'Data Utama', 'extraLabel' => null])`. Tambah `extra` ke state Alpine (`'main'`, `'folders'`, `'extra'`). Baca `tab=extra` dari query string. Render tombol ketiga hanya bila `$extraLabel` terisi, dan `<div :class="moduleTab === 'extra' ? 'block' : 'hidden'">{{ $extra }}</div>`.

- [ ] **Step 6: Pasang tab di halaman Arsip**

Ubah pembuka menjadi:

```blade
<x-portal.module-tabs module-key="arsip" main-label="Arsip Dokumen" :extra-label="'Semua Berkas'">
```

dan sebelum penutup `</x-portal.module-tabs>` tambahkan:

```blade
<x-slot:extra>
  <livewire:portal.archive.file-library />
</x-slot:extra>
```

- [ ] **Step 7: Jalankan test**

Run: `php artisan test --filter="FileLibraryTest|ArchiveManagementTest|ModuleFolderManagerTest"`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Livewire/Portal/Archive resources/views/livewire/portal/archive resources/views/components/portal/module-tabs.blade.php tests/Feature/FileLibraryTest.php
git commit -m "feat: tab semua berkas dengan filter asal dan tanggal"
```

---

### Task 6: Verifikasi menyeluruh, build aset, dokumentasi, dan PR

**Files:**
- Modify: `PRD.md` (tambahan bagian aditif)
- Modify: `DEPLOYMENT.md` (langkah migrasi + backfill)
- Modify: `docs/superpowers/specs/2026-12-09-pusat-berkas-preview-link-design.md` (catatan implementasi)

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test`
Expected: seluruh test PASS, tidak ada warning baru.

- [ ] **Step 2: Build aset**

Run: `npm run build`
Expected: build sukses, `public/build/manifest.json` diperbarui.

- [ ] **Step 3: Periksa tidak ada debug code**

Run: `git diff main -- '*.php' '*.blade.php' | Select-String -Pattern "dd\(|dump\(|console\.log"`
Expected: tidak ada hasil (kecuali kode lama yang sudah ada).

- [ ] **Step 4: Perbarui dokumentasi secara aditif**

- `PRD.md`: tambah bagian "Pusat Berkas (Desember 2026)" berisi pratinjau, tautan, tab Semua Berkas, dan aturan akses Kepegawaian.
- `DEPLOYMENT.md`: tambah langkah `php artisan migrate --force` lalu `php artisan files:backfill-source` pada prosedur update.
- Spec: tambah bagian "Catatan Implementasi" bila ada deviasi.

- [ ] **Step 5: Commit dan push branch**

```bash
git add PRD.md DEPLOYMENT.md docs/superpowers/specs
git commit -m "docs: dokumentasikan pusat berkas dan langkah deploy"
git push -u origin feat/pusat-berkas
```

- [ ] **Step 6: Buat Pull Request**

Gunakan `gh pr create --base main --head feat/pusat-berkas --title "feat: pusat berkas (pratinjau, tautan, arsip terpadu)" --body "<ringkasan + daftar test>"`. Jangan merge tanpa persetujuan user.

---

## Self-Review

- **Cakupan spec:** pratinjau (Task 2-3), tautan (Task 1, 4), daftar semua berkas + filter (Task 5), akses Kepegawaian (Task 1, 2, 5), backfill (Task 1), dokumentasi (Task 6). Semua bagian spec punya task.
- **Review Focus:** lima butir di atas masing-masing punya test di `FilePreviewTest`, `FileLibraryTest`, dan `FileActionsComponentTest`.
- **Konsistensi tipe:** `StoreFile::handle` dipakai seragam; nama properti `externalUrl`/`documentExternalUrl`/`revisionExternalUrl` eksplisit per komponen; route `files.preview` konsisten.
