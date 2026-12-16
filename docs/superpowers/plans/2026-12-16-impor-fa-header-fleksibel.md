# Impor FA Detail dengan Header Fleksibel — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Import FA asli menerima berkas dengan judul laporan yang berbeda (mis. `LAPORAN REALISASI SP2D TA 2026`) selama penanda struktur FA tetap lengkap, tanpa melonggarkan penolakan berkas non-FA.

**Architecture:** Ubah hanya validasi judul dan pengambilan tahun pada `ImportFaDetailAction::parseHeader()`. Judul dicari pada baris awal; tahun diambil dari pola `TA <yyyy>` pada judul atau, bila tidak ada, dari baris `Periode <Bulan> <yyyy>`. Seluruh penanda struktur dan perhitungan total yang ada tetap dipertahankan.

**Tech Stack:** PHP 8.3, Laravel 13, OpenSpout XLSX Reader, PHPUnit 12.5, Livewire 4.4.

**Spec:** `docs/superpowers/specs/2026-12-16-impor-fa-header-fleksibel-design.md`

## Global Constraints

- Komentar kode, pesan commit, dan dokumentasi memakai Bahasa Indonesia.
- Tidak mengubah skema database, route, dependency, UI impor, format ekstraksi, atau aturan baris `GG`/pengecualian.
- Pertahankan validasi `expectedYear`, periode, kolom wajib, baris `JUMLAH SELURUHNYA`, dan total yang ada.
- Gunakan `FaExcelFixture::make([...])` untuk berkas uji; jangan bergantung pada berkas di folder Downloads.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Judul `LAPORAN REALISASI SP2D TA 2026` (berkas pengguna `(51).xlsx`) harus diterima → test varian judul realisasi di Task 1.
- Judul lama `LAPORAN KETERSEDIAAN DANA DETAIL TA 2026` harus tetap diterima → test regresi judul lama di Task 1.
- Beras bukan laporan FA (`BUKAN LAPORAN FA`) harus tetap ditolak tanpa snapshot tersimpan → test yang sudah ada + penegasan di Task 1.
- Tahun pada judul berbeda dengan tahun `Periode` harus ditolak → test konflik tahun di Task 1.
- Berkas tanpa penanda struktur (`pagu revisi` / `sisa anggaran` dihapus) harus ditolak meski judulnya valid → test penanda struktur di Task 1.
- `expectedYear` yang berbeda dari tahun berkas harus tetap ditolak sebelum snapshot dibuat → test yang sudah ada (`test_upload_tahun_berbeda_ditolak_sebelum_membuat_snapshot`) dijalankan ulang di Task 2.

---

### Task 1: Deteksi judul umum dan tahun dari judul/periode

**Files:**
- Modify: `app/Domain/Finance/Actions/ImportFaDetailAction.php` (`parseHeader()`, baris 93–140)
- Test: `tests/Feature/FaImportTest.php`

**Interfaces:**
- Consumes: `FaExcelFixture::make(array $overrides = [])` dengan override `header_pertama`, `periode`, `tahun` (sudah ada).
- Produces: `parseHeader()` tetap mengembalikan `[$year, $periodLabel, $periodDate, $totals]`; `handle()` tidak berubah.

- [ ] **Step 1: Tulis test yang gagal untuk varian judul realisasi**

Tambahkan di `FaImportTest.php`:

```php
public function test_judul_laporan_realisasi_sp2d_diterima(): void
{
    $import = app(ImportFaDetailAction::class)->handle(
        FaExcelFixture::make(['header_pertama' => 'LAPORAN REALISASI SP2D TA 2026'])
    );

    $this->assertSame(2026, $import->year);
    $this->assertSame('Desember 2026', $import->period_label);
    $this->assertCount(20, $import->rows);
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=test_judul_laporan_realisasi_sp2d_diterima`
Expected: FAIL dengan `InvalidFaFileException: Header laporan FA tidak dikenali.`

- [ ] **Step 3: Tulis test gagal untuk varian judul lain, konflik tahun, dan struktur hilang**

Tambahkan tiga test:

```php
public function test_judul_laporan_fa_detail_diterima(): void
{
    $import = app(ImportFaDetailAction::class)->handle(
        FaExcelFixture::make(['header_pertama' => 'LAPORAN FA DETAIL TA 2026'])
    );

    $this->assertSame(2026, $import->year);
    $this->assertCount(20, $import->rows);
}

public function test_tahun_diambil_dari_periode_bila_judul_tanpa_tahun(): void
{
    $import = app(ImportFaDetailAction::class)->handle(
        FaExcelFixture::make(['header_pertama' => 'LAPORAN REALISASI SP2D'])
    );

    $this->assertSame(2026, $import->year);
    $this->assertSame('Desember 2026', $import->period_label);
}

public function test_tahun_judul_yang_berbeda_dari_periode_ditolak(): void
{
    $this->expectException(InvalidFaFileException::class);

    app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
        'header_pertama' => 'LAPORAN REALISASI SP2D TA 2025',
        'periode' => 'Periode Desember 2026',
    ]));
}

public function test_judul_valid_tanpa_penanda_struktur_ditolak(): void
{
    $this->expectException(InvalidFaFileException::class);

    app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
        'header_pertama' => 'LAPORAN REALISASI SP2D TA 2026',
        'kolom_wajib' => 'Kolom Lain',
    ]));
}
```

Untuk test terakhir, tambahkan override `kolom_wajib` pada `FaExcelFixture::make()` (baris 22) yang mengganti teks `'Pagu Revisi'` dan `'SISA ANGGARAN'` bila diberikan. Simpan perubahan fixture pada commit yang sama.

- [ ] **Step 4: Jalankan kelima test dan pastikan gagal sesuai alasan masing-masing**

Run: `php artisan test --filter="test_judul_laporan_realisasi_sp2d_diterima|test_judul_laporan_fa_detail_diterima|test_tahun_diambil_dari_periode_bila_judul_tanpa_tahun|test_tahun_judul_yang_berbeda_dari_periode_ditolak|test_judul_valid_tanpa_penanda_struktur_ditolak"`
Expected: tiga test penerimaan FAIL (header tidak dikenali); dua test penolakan dapat FAIL karena belum ada aturan konflik tahun/penanda (bukan error tak terduga).

- [ ] **Step 5: Implementasikan `parseHeader()`**

Pada `app/Domain/Finance/Actions/ImportFaDetailAction.php`:
- Cari baris judul pertama yang tidak kosong dalam 12 baris awal (bukan lagi menggabungkan seluruhnya untuk judul).
- Harus memuat `LAPORAN` (case-insensitive) dan salah satu kata kunci: `REALISASI`, `KETERSEDIAAN DANA`, `FA`. Jika tidak, lempar `InvalidFaFileException('Header laporan FA tidak dikenali.')`.
- Ambil tahun dari `TA\s*(\d{4})` pada judul; bila judul tidak memuatnya, ambil dari `Periode\s+([A-Za-z]+)\s+(\d{4})` pada `$all`. Jika tahun judul dan tahun periode sama-sama ada tetapi berbeda, lempar `InvalidFaFileException('Tahun anggaran pada judul dan periode FA tidak sesuai.')`.
- Pertahankan: validasi nama bulan, `pagu revisi` + `sisa anggaran`, baris `JUMLAH SELURUHNYA`, seluruh indeks total, dan `$periodLabel`/`$periodDate`.

- [ ] **Step 6: Jalankan test grup dan pastikan lulus**

Run: `php artisan test --filter="FaImportTest"`
Expected: PASS tanpa melemahkan test lama.

- [ ] **Step 7: Commit**

```bash
git add app/Domain/Finance/Actions/ImportFaDetailAction.php tests/Feature/FaImportTest.php tests/Support/FaExcelFixture.php
git commit -m "fix: terima variasi judul laporan FA dengan struktur tetap valid"
```

---

### Task 2: Regresi, verifikasi berkas nyata, dan dokumentasi

**Files:**
- Modify: `PRD.md` (tambah bagian 9.17 secara aditif)

**Interfaces:**
- Consumes: `ImportFaDetailAction::handle()` dari Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Domain/Finance/Actions/ImportFaDetailAction.php tests/Feature/FaImportTest.php tests/Support/FaExcelFixture.php
```
Expected: PASS, tanpa format failure.

- [ ] **Step 2: Verifikasi langsung dengan berkas pengguna**

Jalankan skrip sekali pakai yang memanggil `ImportFaDetailAction::handle()` untuk `C:\Users\lenovo\Downloads\Laporan Fa Detail (16 Segmen) (51).xlsx` pada database lokal terisolasi; pastikan tidak ada `InvalidFaFileException`, tahun 2026, periode `Desember 2026`, dan jumlah baris > 0. Hapus skrip/snapshot uji setelahnya.

- [ ] **Step 3: Catat PRD secara aditif**

Tambah bagian `### 9.17 Deteksi Header FA Detail yang Fleksibel (Aditif — Desember 2026)` yang menjelaskan: variasi judul diterima selama memuat `LAPORAN` + kata kunci FA dan penanda struktur lengkap; tahun dapat diambil dari judul atau periode; berkas non-FA dan tahun bertolak belakang tetap ditolak; tanpa perubahan skema/route/library.

- [ ] **Step 4: Commit dan build**

```bash
git add PRD.md
git commit -m "docs: catat deteksi header FA detail yang fleksibel"
npm run build
```
Expected: commit dibuat dan build sukses.

- [ ] **Step 5: Review dan integrasi**

Jalankan fresh-context review seluruh diff. Perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
