# Impor File Ekspor SIMPEG ke Menu Kepegawaian Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memungkinkan Admin Kepegawaian (`pegawai.manage`) mengunggah file hasil ekspor resmi SIMPEG BPS (`.xls` BIFF8 maupun `.xlsx`) dari halaman Kepegawaian untuk memperbarui data pegawai secara massal, menghitung jadwal KGB/Pensiun, memetakan Pangkat ASN, dan mencatat riwayat sinkronisasi.

**Architecture:** `ImportSimpegXlsAction` membaca file `.xls` (melalui parser OLE2/BIFF8 murni di PHP tanpa bergantung pada Excel/LibreOffice eksternal) maupun `.xlsx` (melalui `OpenSpout\Reader\XLSX\Reader`), memvalidasi struktur header wajib SIMPEG sebelum membuka perubahan data, lalu memperbarui pegawai berdasarkan `NIP` 18 digit di dalam transaksi database dan mencatat hasilnya ke `simpeg_imports` serta `simpeg_import_issues`. Komponen Livewire `EmployeeDirectory` menyediakan modal unggah berkas sementara untuk pengguna berizin `pegawai.manage` dan menghapus berkas sementara setelah selesai diproses.

**Tech Stack:** Laravel 13, PHP 8.3, Livewire 4, Eloquent, MySQL, OpenSpout (XLSX), PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-11-29-impor-ekspor-simpeg-design.md`

## Global Constraints

- Hanya pengguna dengan permission `pegawai.manage` yang dapat membuka modal atau menjalankan impor file SIMPEG.
- Dilarang menambah dependency baru di `composer.json` atau `package.json`; pembacaan `.xls` (BIFF8) menggunakan PHP stdlib dan `.xlsx` menggunakan `openspout/openspout` yang sudah terpasang.
- Validasi header wajib (`NIP`, `Nama`, `Jabatan`, `Gol.Akhir`, `TMT Gol.`, `Status`) harus dilakukan sebelum menyentuh data pegawai; jika gagal, lempar `InvalidArgumentException` tanpa mengubah data pegawai.
- Pencocokan pegawai hanya menggunakan `NIP` (18 digit); NIP yang tidak dikenal di database BAGASTA dicatat ke `simpeg_import_issues` dan tidak membuat pegawai baru.
- Pegawai di database BAGASTA yang tidak muncul di file ekspor tidak dihapus dan tidak dinonaktifkan otomatis.
- Tiga grafik statistik (`eduChart`, `genderChart`, `statusChart`), tema warna BPS, dan tab Folder Dokumen di halaman Kepegawaian wajib tetap utuh.
- Gunakan Bahasa Indonesia untuk komentar kode dan pesan commit.

## Review Focus

- File dengan header yang bukan format ekspor SIMPEG (mis. kolom `NIP` atau `Gol.Akhir` tidak ada) harus ditolak sebelum ada perubahan pada `employees` atau `simpeg_imports`.
- Baris dengan `NIP` 18 digit yang belum terdaftar di `employees` harus menghasilkan `SimpegImportIssue` (`issue_records` bertambah) tanpa membuat baris `Employee` baru, sementara baris valid lainnya di file yang sama tetap diperbarui.
- Pegawai yang sudah ada di database tetapi absen dari file ekspor harus tetap `is_active = true` dan datanya tidak berubah.
- Kolom opsional yang kosong pada file ekspor tidak boleh menghapus (`null`-kan) nilai yang sudah terisi di database BAGASTA.
- Pengguna dengan role `Pegawai` (tanpa `pegawai.manage`) yang memanggil `openSimpegImport` atau `saveSimpegImport` harus ditolak dengan HTTP 403.

---

### Task 1: Action Impor File Ekspor SIMPEG (`ImportSimpegXlsAction`)

**Files:**
- Create: `app/Domain/Employee/Actions/ImportSimpegXlsAction.php`
- Test: `tests/Feature/SimpegExportFileImportTest.php`

**Interfaces:**
- Produces: `App\Domain\Employee\Actions\ImportSimpegXlsAction::handle(UploadedFile|string $file): SimpegImport`

- [ ] **Step 1: Write the failing tests for `ImportSimpegXlsAction`**

Buat `tests/Feature/SimpegExportFileImportTest.php` yang menguji:
1. `test_action_mengimpor_file_xlsx_dan_memperbarui_data_pegawai_beserta_pangkat_kgb_dan_pensiun()`:
   - Buat pegawai `Ben Boman Limbong, A.Md.` (`nip = '199204132025061002'`, `employment_status = 'CPNS'`) dan `Joni Saputra Hasibuan` (`nip = '199902222025211017'`, `employment_status = 'PPPK'`, `email = 'jonihasibuan-pppk@bps.go.id'`).
   - Buat file `.xlsx` sementara via `OpenSpout\Writer\XLSX\Writer` dengan header resmi SIMPEG (`NIP BPS`, `NIP`, `Nama`, `Kode.Org`, `Jabatan`, `Wilayah`, `TMT Jab.`, `Gol.Akhir`, `TMT Gol.`, `Status`, `Pend.(SK)`, `Tgl.Ijazah`, `TMT CPNS`, `MKS thn`, `MKS bln`, `MK+ thn`, `MK+ bln`, `Tempat Lahir`, `Tgl.Lahir`, `JK`, `Agama`, `Username`) berisi:
     - Baris valid `199204132025061002` (`NIP BPS = 340063707`, `Jabatan = Pranata Keuangan APBN Terampil Subbagian Umum`, `Gol.Akhir = II/c`, `TMT Gol. = 01-06-2025`, `Status = PNS`, `Pend.(SK) = D III Akuntansi`, `TMT CPNS = 01-06-2025`, `Tgl.Lahir = 13-04-1992`, `JK = LK`, `Username = ben.boman`).
     - Baris NIP tidak dikenal `199999992025011001`.
   - Panggil `app(ImportSimpegXlsAction::class)->handle($xlsxPath)`.
   - Assert `SimpegImport`: `source === 'simpeg_export'`, `total_records === 2`, `updated_records === 1`, `issue_records === 1`, `status === 'completed_with_issues'`.
   - Assert Ben Boman: `old_nip === '340063707'`, `employment_status === 'PNS'`, `position->name === 'Pranata Keuangan APBN Terampil Subbagian Umum'`, `grade->code === 'II/c'`, `rank->name === 'Pengatur'`, `email === 'ben.boman@bps.go.id'`, `gender === 'L'`, `education === 'D III Akuntansi'`, `birth_date->format('Y-m-d') === '1992-04-13'`, `retirement_date->format('Y-m-d') === '2050-05-01'`, `next_salary_review_date->format('Y-m-d') === '2027-06-01'`.
   - Assert Joni Saputra (absen dari file) tetap ada, `is_active === true`, `email === 'jonihasibuan-pppk@bps.go.id'`.
   - Assert NIP `199999992025011001` tidak dibuat di `employees` dan tercatat di `simpeg_import_issues`.
2. `test_action_menolak_file_dengan_header_tidak_sesuai_sebelum_mengubah_data()`:
   - Buat `.xlsx` dengan header `['No', 'Nama Lengkap', 'Alamat']`.
   - Expect `\InvalidArgumentException::class` saat `handle()` dipanggil, dan `SimpegImport::count() === 0`.
3. `test_action_tidak_menghapus_nilai_lama_ketika_kolom_opsional_kosong()`:
   - Pegawai memiliki `email = 'existing@bps.go.id'` dan `education = 'S-1 Statistika'`.
   - Baris ekspor memiliki `Username = ''` dan `Pend.(SK) = ''`.
   - Setelah `handle()`, `email` dan `education` lama tetap utuh.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=SimpegExportFileImportTest`
Expected: FAIL with `Class "App\Domain\Employee\Actions\ImportSimpegXlsAction" not found`

- [ ] **Step 3: Implement `ImportSimpegXlsAction` in `app/Domain/Employee/Actions/ImportSimpegXlsAction.php`**

Implementasikan `ImportSimpegXlsAction` dengan:
- `public function handle(UploadedFile|string $file): SimpegImport`
- Deteksi format file berdasarkan magic bytes (`\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1` untuk BIFF8 `.xls`, `PK\x03\x04` untuk `.xlsx`).
- Parser OLE2 + BIFF8 murni di PHP untuk `.xls` (membaca stream `Workbook`/`Book` dari sektor FAT/MiniFAT OLE2, mem-parse record `BOF`, `SST` (`0x00FC`), `LABELSST` (`0x00FD`), `LABEL` (`0x0204`), `RK` (`0x027E`), `MULRK` (`0x00BD`), `NUMBER` (`0x0203`) pada sheet pertama) dan `OpenSpout\Reader\XLSX\Reader` untuk `.xlsx`.
- Validasi baris header pertama wajib memuat kolom `nip`, `nama`, `jabatan`, `gol.akhir`, `tmt gol.`, `status` (case-insensitive); lempar `\InvalidArgumentException('Format header file tidak sesuai dengan ekspor Daftar Pegawai SIMPEG BPS.')` bila tidak cocok.
- Pemetaan kode golongan ke nama pangkat di konstanta `GRADE_RANK_MAP`:
  - `'IV/e' => 'Pembina Utama'`, `'IV/d' => 'Pembina Utama Madya'`, `'IV/c' => 'Pembina Utama Muda'`, `'IV/b' => 'Pembina Tingkat I'`, `'IV/a' => 'Pembina'`
  - `'III/d' => 'Penata Tingkat I'`, `'III/c' => 'Penata'`, `'III/b' => 'Penata Muda Tingkat I'`, `'III/a' => 'Penata Muda'`
  - `'II/d' => 'Pengatur Tingkat I'`, `'II/c' => 'Pengatur'`, `'II/b' => 'Pengatur Muda Tingkat I'`, `'II/a' => 'Pengatur Muda'`
  - `'IX' => 'Golongan IX'`, `'VII' => 'Golongan VII'`, `'V' => 'Golongan V'`
- `Position::firstOrCreate(['name' => $posName], ['is_active' => true])`, `Grade::firstOrCreate(['code' => $gradeCode], ['name' => "Golongan {$gradeCode}"])`, dan `Rank::firstOrCreate(['code' => $gradeCode], ['name' => $rankName])`.
- Kalkulasi `retirement_date` (`birth_date + 58 tahun -> startOfMonth()->addMonth()`) dan `next_salary_review_date` (kelipatan 2 tahun dari `rank_start_date` atau `cpns_start_date` hingga `> today()`) bila kolom di pegawai masih kosong.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=SimpegExportFileImportTest`
Expected: PASS (3 tests)

---

### Task 2: Tombol, Modal Upload, dan Tampilan NIP BPS di `EmployeeDirectory`

**Files:**
- Modify: `app/Livewire/Portal/Employee/EmployeeDirectory.php`
- Modify: `resources/views/livewire/portal/employee/employee-directory.blade.php`
- Modify: `tests/Feature/SimpegExportFileImportTest.php`

**Interfaces:**
- Consumes: `App\Domain\Employee\Actions\ImportSimpegXlsAction::handle(UploadedFile|string $file): SimpegImport`
- Produces: Livewire properties `$showSimpegImport`, `$simpegImportFile`, and actions `openSimpegImport()`, `closeSimpegImport()`, `saveSimpegImport()` on `App\Livewire\Portal\Employee\EmployeeDirectory`

- [ ] **Step 1: Add Livewire component tests in `tests/Feature/SimpegExportFileImportTest.php`**

Tambahkan 2 test:
1. `test_admin_kepegawaian_dapat_mengunggah_file_ekspor_simpeg_lewat_komponen_livewire()`
2. `test_pegawai_biasa_ditolak_membuka_atau_menjalankan_impor_file_simpeg()`

- [ ] **Step 2: Run test to verify new Livewire tests fail**

Run: `php artisan test --filter=SimpegExportFileImportTest`
Expected: FAIL on missing Livewire method `openSimpegImport`

- [ ] **Step 3: Implement upload actions in `EmployeeDirectory.php` and modal/NIP BPS display in `employee-directory.blade.php`**

- Di `EmployeeDirectory.php`: tambahkan `$showSimpegImport = false`, `$simpegImportFile`, `openSimpegImport()`, `closeSimpegImport()`, dan `saveSimpegImport()` dengan otorisasi `pegawai.manage` serta hapus file temporary Livewire sesudah diproses.
- Di `employee-directory.blade.php`: tambahkan tombol `Impor SIMPEG (.xls)` bagi `@can('pegawai.manage')`, tampilkan `BPS: {{ $emp->old_nip }}` di bawah NIP jika ada, dan modal upload `.xls`/`.xlsx` tanpa mengubah grafik maupun tab Folder Dokumen.

- [ ] **Step 4: Run test suite and build to verify everything passes**

Run: `php artisan test --filter="Simpeg|Employee"`
Expected: PASS

- [ ] **Step 5: Commit and sync to main local workspace (`F:/dev1/Bagasta`), then import `Daftar Pegawai_20261129153307.xls`**

```bash
git add docs/superpowers/specs/2026-11-29-impor-ekspor-simpeg-design.md docs/superpowers/plans/2026-11-29-impor-ekspor-simpeg.md app/Domain/Employee/Actions/ImportSimpegXlsAction.php app/Livewire/Portal/Employee/EmployeeDirectory.php resources/views/livewire/portal/employee/employee-directory.blade.php tests/Feature/SimpegExportFileImportTest.php
git commit -m "feat: tambahkan fitur impor file ekspor SIMPEG di menu kepegawaian"
```
