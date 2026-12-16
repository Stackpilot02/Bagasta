# Snapshot FA Aktif = Terbitan Terakhir (Hapus "Jadikan Aktif") — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menghapus tombol dan aksi **Jadikan aktif** dari riwayat impor FA; snapshot yang diterbitkan terakhir otomatis menjadi satu-satunya yang aktif (`PUBLISHED`), sedangkan arsip hanya bisa dilihat atau diduplikasi.

**Architecture:** `FaImportManager::publish()` sudah mengarsipkan `PUBLISHED` lama dan menetapkan snapshot baru sebagai `PUBLISHED`, serta `BudgetFaImport::activeForYear()` sudah memilih `PUBLISHED` terbaru. Perubahan hanya menghapus method `activate()` dan tombolnya di view, lalu menyesuaikan/menambah test yang mengunci aturan baru.

**Tech Stack:** PHP 8.3, Laravel 13, Livewire 4.4, PHPUnit 12.5.

**Spec:** `docs/superpowers/specs/2026-12-16-snapshot-fa-aktif-terbitan-terakhir-design.md`

## Global Constraints

- Komentar kode, pesan commit, dan dokumentasi memakai Bahasa Indonesia.
- Tanpa perubahan skema database, route, dependency, atau status tersimpan (`draft`, `published`, `archived`).
- Tidak menghapus data snapshot lama; riwayat tetap utuh.
- Tidak mengubah aturan duplikat, simpan draf, atau validasi terbit.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Tombol **Jadikan aktif** tidak muncul lagi untuk snapshot `ARCHIVED` → test `test_riwayat_tidak_menampilkan_tombol_jadikan_aktif` di Task 1.
- Snapshot terbit terakhir otomatis aktif → assertion `activeForYear()` di `test_publikasi_mengarsipkan_snapshot_tahun_sama` dan test duplikat di Task 1.
- Aksi `activate` tidak dapat dipanggil lagi dari klien → assertion `method_exists` di Task 1.
- Mengarsipkan snapshot lama tidak menghapus riwayat; duplikat tetap draf → test duplikat di Task 1.
- Aksi Lihat dan Duplikat tetap tersedia pada arsip → assertion `assertSee` di Task 1.

---

### Task 1: Hapus aksi "Jadikan aktif" dan kunci aturan terbitan terakhir

**Files:**
- Modify: `app/Livewire/Portal/Finance/FaImportManager.php` (hapus `activate()` sekitar baris 186–199)
- Modify: `resources/views/livewire/portal/finance/fa-import-manager.blade.php` (kolom Aksi riwayat, baris 103)
- Test: `tests/Feature/FaImportTest.php`

**Interfaces:**
- Consumes: `BudgetFaImport::activeForYear(int $year): ?self`, `BudgetFaImport::STATUS_PUBLISHED`, `BudgetFaImport::STATUS_ARCHIVED`, `FaImportManager::publish()`, `FaImportManager::duplicate(int $importId)` (semua sudah ada).
- Produces: `FaImportManager` tanpa method `activate()`; view riwayat tanpa tombol **Jadikan aktif**.

- [ ] **Step 1: Tulis test yang gagal untuk hilangnya tombol dan aturan aktif**

Tambahkan dua test di `FaImportTest.php` setelah `test_duplikat_dan_aktivasi_tidak_menimpa_riwayat`:

```php
public function test_riwayat_tidak_menampilkan_tombol_jadikan_aktif(): void
{
    $admin = $this->userWith('keuangan.manage');
    $published = app(ImportFaDetailAction::class)->handle($this->upload());
    $published->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);
    $archived = app(ImportFaDetailAction::class)->handle($this->upload());
    $archived->update(['status' => BudgetFaImport::STATUS_ARCHIVED]);

    Livewire::actingAs($admin)
        ->test(FaImportManager::class, ['year' => 2026])
        ->assertDontSee('Jadikan aktif')
        ->assertSee('Lihat')
        ->assertSee('Duplikat');
}

public function test_aksi_activate_sudah_dihapus(): void
{
    $this->assertFalse(method_exists(FaImportManager::class, 'activate'));
}
```

Perbarui `test_publikasi_mengarsipkan_snapshot_tahun_sama` dengan menambah assertion setelah baris 427:

```php
$this->assertSame($second->id, BudgetFaImport::activeForYear(2026)?->id);
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter="test_riwayat_tidak_menampilkan_tombol_jadikan_aktif|test_aksi_activate_sudah_dihapus"`
Expected: kedua test FAIL (masih ada teks "Jadikan aktif" dan method `activate` masih ada).

- [ ] **Step 3: Hapus method `activate()`**

Hapus seluruh method `activate(int $importId): void` dari `app/Livewire/Portal/Finance/FaImportManager.php`.

- [ ] **Step 4: Hapus tombol "Jadikan aktif" di view riwayat**

Pada `resources/views/livewire/portal/finance/fa-import-manager.blade.php` baris 103, ganti:

```blade
@if($item['status'] === 'archived')<button type="button" wire:click="activate({{ $item['id'] }})" class="text-bps-green-700">Jadikan aktif</button>@endif
```

dengan menghapus bagian `@if(...)` tersebut sehingga baris aksi hanya memiliki tombol **Lihat** dan (untuk pengguna dengan izin kelola) **Duplikat**.

- [ ] **Step 5: Sesuaikan test duplikat**

Ganti `test_duplikat_dan_aktivasi_tidak_menimpa_riwayat` menjadi:

```php
public function test_duplikat_menjadi_draf_dan_terbit_baru_menjadi_aktif(): void
{
    $admin = $this->userWith('keuangan.manage');

    $published = app(ImportFaDetailAction::class)->handle($this->upload());
    $published->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);

    $component = Livewire::actingAs($admin)->test(FaImportManager::class, ['year' => 2026]);

    $component->call('duplicate', $published->id)->assertHasNoErrors();
    $draftId = $component->get('currentImportId');

    $this->assertNotNull($draftId);
    $this->assertNotSame($published->id, $draftId);
    $this->assertSame(BudgetFaImport::STATUS_DRAFT, BudgetFaImport::findOrFail($draftId)->status);
    $this->assertSame(2, (int) BudgetFaImport::findOrFail($draftId)->version);

    $component->call('publish')->assertHasNoErrors();

    $this->assertSame(BudgetFaImport::STATUS_ARCHIVED, $published->fresh()->status);
    $this->assertSame(BudgetFaImport::STATUS_PUBLISHED, BudgetFaImport::findOrFail($draftId)->status);
    $this->assertSame($draftId, BudgetFaImport::activeForYear(2026)?->id);
    $this->assertSame(2, BudgetFaImport::count());
}
```

- [ ] **Step 6: Jalankan test Task 1 dan pastikan lulus**

Run: `php artisan test --filter="FaImportTest"`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Portal/Finance/FaImportManager.php resources/views/livewire/portal/finance/fa-import-manager.blade.php tests/Feature/FaImportTest.php
git commit -m "fix: hapus aksi jadikan aktif dan pakai terbitan terakhir sebagai snapshot aktif"
```

---

### Task 2: Regresi, dokumentasi PRD, dan build

**Files:**
- Modify: `PRD.md` (tambah bagian 9.19 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Livewire/Portal/Finance/FaImportManager.php tests/Feature/FaImportTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah bagian `### 9.19 Snapshot FA Aktif adalah Terbitan Terakhir (Aditif — Desember 2026)` yang menjelaskan: tombol/aksi **Jadikan aktif** dihapus; snapshot aktif adalah snapshot `PUBLISHED` terbaru untuk tahun terpilih; menerbitkan snapshot baru otomatis mengarsipkan snapshot aktif sebelumnya; arsip hanya bisa **Lihat** dan **Duplikat**, lalu duplikat dapat diterbitkan untuk menjadi aktif; riwayat dan skema data tidak berubah.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-snapshot-fa-aktif-terbitan-terakhir-design.md docs/superpowers/plans/2026-12-16-snapshot-fa-aktif-terbitan-terakhir.md
git commit -m "docs: catat snapshot FA aktif adalah terbitan terakhir"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
