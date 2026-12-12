# Filter Arsip: Kecualikan File Transaksional Keuangan & Kinerja

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menu Arsip → "Semua Berkas" tidak menampilkan file realisasi Keuangan dan bukti Kinerja, tetapi tetap menampilkan dokumen dari Folder Dokumen kedua modul.

**Architecture:** Tambah konstanta modul transaksional di `FileSource`, lalu filter di query `FileLibrary` memakai subquery `module_documents.file_id`. File modul tersebut tetap tampil bila terdaftar sebagai dokumen folder.

**Tech Stack:** Laravel, Livewire, Eloquent, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-12-filter-arsip-dokumen-design.md`

## Global Constraints

- Bahasa komentar kode: Indonesia.
- Tanpa migrasi, tanpa perubahan data lama.
- File di modul asal tidak dihapus atau dipindah.
- Super Admin dan Pegawai melihat aturan pengecualian yang sama.

## Review Focus

- File `keuangan`/`kinerja` tanpa dokumen folder disembunyikan untuk semua peran.
- File Folder Dokumen bernama sama tetap tampil.
- Modul lain (`arsip`, `bmn`, dst.) tidak terpengaruh.

---

### Task 1: Kecualikan file transaksional dari daftar Semua Berkas

**Files:**
- Modify: `app/Domain/Shared/Support/FileSource.php` (tambah konstanta)
- Modify: `app/Livewire/Portal/Archive/FileLibrary.php:65-78` (filter query)
- Test: `tests/Feature/FileLibraryTest.php`

**Interfaces:**
- Consumes: `FileSource::LABELS`, tabel `module_documents(file_id)`.
- Produces: `FileSource::ARCHIVE_EXCLUDED` = `['keuangan', 'kinerja']` (array konstanta publik).

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/FileLibraryTest.php`:

```php
public function test_berkas_realisasi_dan_kinerja_tidak_tampil_di_semua_berkas(): void
{
    $this->file('keuangan', 'internal', 'Realisasi Anggaran.xlsx');
    $this->file('kinerja', 'internal', 'Bukti Kinerja.pdf');
    $this->file('arsip', 'internal', 'Dokumen Umum.pdf');

    Livewire::actingAs($this->user('Pegawai'))
        ->test(FileLibrary::class)
        ->assertSee('Dokumen Umum.pdf')
        ->assertDontSee('Realisasi Anggaran.xlsx')
        ->assertDontSee('Bukti Kinerja.pdf');
}

public function test_dokumen_folder_keuangan_dan_kinerja_tetap_tampil_di_semua_berkas(): void
{
    $keuangan = $this->file('keuangan', 'internal', 'Folder Keuangan.xlsx');
    $kinerja = $this->file('kinerja', 'internal', 'Folder Kinerja.pdf');

    foreach (['keuangan' => $keuangan, 'kinerja' => $kinerja] as $module => $file) {
        $folder = ModuleFolder::create([
            'module_key' => $module,
            'name' => 'Dokumen '.$module,
            'created_by' => null,
        ]);
        ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => $file->original_name,
            'file_id' => $file->id,
        ]);
    }

    Livewire::actingAs($this->user('Pegawai'))
        ->test(FileLibrary::class)
        ->assertSee('Folder Keuangan.xlsx')
        ->assertSee('Folder Kinerja.pdf');
}
```

Tambahkan import `App\Domain\Shared\Models\ModuleDocument` dan `App\Domain\Shared\Models\ModuleFolder`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test tests/Feature/FileLibraryTest.php --filter="tidak_tampil|tetap_tampil"`
Expected: 2 test gagal (file transaksional masih terlihat).

- [ ] **Step 3: Implementasi**

Di `FileSource`, tambahkan setelah konstanta `RESTRICTED`:

```php
/** Modul yang berkas transaksionalnya tidak masuk daftar Arsip; dokumen folder tetap masuk. */
public const ARCHIVE_EXCLUDED = ['keuangan', 'kinerja'];
```

Di `FileLibrary::getFilesProperty()`, sisipkan sebelum `when(...)` visibilitas:

```php
->where(function ($q) {
    $q->whereNotIn('source_module', FileSource::ARCHIVE_EXCLUDED)
        ->orWhereIn('id', ModuleDocument::query()->whereNotNull('file_id')->select('file_id'));
})
```

Tambahkan import `App\Domain\Shared\Models\ModuleDocument`.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test tests/Feature/FileLibraryTest.php`
Expected: semua test lulus.

- [ ] **Step 5: Verifikasi penuh lalu commit**

Run: `php artisan test`, `vendor\bin\pint app/Domain/Shared/Support/FileSource.php app/Livewire/Portal/Archive/FileLibrary.php tests/Feature/FileLibraryTest.php`, `git diff --check`
Expected: semua lulus, tanpa diff error.

```bash
git add app/Domain/Shared/Support/FileSource.php app/Livewire/Portal/Archive/FileLibrary.php tests/Feature/FileLibraryTest.php
git commit -m "feat: kecualikan berkas realisasi dan kinerja dari daftar arsip"
```
