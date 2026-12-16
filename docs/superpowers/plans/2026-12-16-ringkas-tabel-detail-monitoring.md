# Ringkas Tabel Detail Monitoring JP — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menghapus kolom **Nilai / Entri** (daftar entri dan teks "Belum ada entri.") dari tabel pegawai halaman detail monitoring untuk item bertipe angka/JP, tanpa mengubah kolom **Bukti Dokumen** item dokumen, dan mengunci tautan **Lihat semua** ke halaman detail item yang sesuai.

**Architecture:** Perubahan view `monitoring-index.blade.php` membungkus kolom detail dengan kondisi item bukan angka (`isNumeric()`), serta menghapus properti terhitung `entryMap` yang tidak lagi dipakai di `MonitoringIndex`. Perilaku lain (status/progres, tambah entri, koreksi, pending submissions) tidak berubah.

**Tech Stack:** Laravel 13, Livewire 4.4, PHPUnit 12.5, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-16-ringkas-tabel-detail-monitoring-design.md`

## Global Constraints

- Kolom **Bukti Dokumen** untuk item dokumen tidak diubah.
- Tidak ada perubahan skema database, route, dependency, atau logika perhitungan/usulan/verifikasi.
- Kolom **Status** tetap menampilkan badge, progres angka (`x / target unit`), keterangan pending, dan "Dikoreksi manual"; kolom **Aksi** tetap.
- Komentar, pesan commit, dan dokumentasi Bahasa Indonesia.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` pada file PHP yang diubah, dan `npm run build` harus lulus.

## Review Focus

- Item angka/JP tidak lagi menampilkan header `Nilai / Entri`, teks `Belum ada entri.`, maupun daftar judul entri di tabel pegawai; nama pegawai dan progres tetap tampil → test Task 1.
- Item dokumen tetap menampilkan header `Bukti Dokumen` dan tautan dokumen → test Task 1.
- Tautan **Lihat semua** di kartu Dashboard mengarah ke `/monitoring?item=<slug>` dan halaman memilih item sesuai slug → test Task 1.
- Tabel usulan menunggu verifikasi tetap menampilkan kegiatan dan aksi verifikasi → test lama `MonitoringJpTest` tetap lulus.

---

### Task 1: Hapus kolom Nilai / Entri untuk item angka dan kunci tautan Lihat semua

**Files:**
- Modify: `resources/views/livewire/portal/monitoring/monitoring-index.blade.php` (tabel pegawai sekitar `<th>` `Nilai / Entri` / `Bukti Dokumen` dan `<td>` detail, baris ±200–290)
- Modify: `app/Livewire/Portal/Monitoring/MonitoringIndex.php` (hapus properti terhitung `getEntryMapProperty()`)
- Test: `tests/Feature/MonitoringDetailTest.php`
- Test: `tests/Feature/MonitoringDashboardTest.php`

**Interfaces:**
- Consumes: `MonitoringItem::isNumeric()`, `MonitoringItem::isDocument()`, `MonitoringIndex::$rows`, `MonitoringProgressService` (sudah ada).
- Produces: view tabel pegawai untuk item angka tanpa kolom detail; `MonitoringIndex` tanpa `entryMap`; tautan `route('monitoring.index', ['item' => $item->slug])` tetap.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `MonitoringDetailTest.php`:

```php
public function test_item_angka_tidak_menampilkan_kolom_nilai_atau_entri(): void
{
    $item = MonitoringItem::create([
        'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
        'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
        'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
    ]);
    MonitoringEntry::create([
        'monitoring_item_id' => $item->id,
        'employee_id' => $this->employee->id,
        'period_year' => 2026,
        'period_month' => null,
        'title' => 'Workshop Manual JP',
        'value' => 8,
        'source' => 'manual',
    ]);

    Livewire::actingAs($this->manager)
        ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
        ->assertSee('Jhoni')
        ->assertSee('8 / 20 JP')
        ->assertSee('Tambah entri')
        ->assertDontSee('Nilai / Entri')
        ->assertDontSee('Belum ada entri.')
        ->assertDontSee('Workshop Manual JP');
}

public function test_item_dokumen_tetap_menampilkan_kolom_bukti_dokumen(): void
{
    Livewire::actingAs($this->manager)
        ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
        ->assertSee('Bukti Dokumen')
        ->assertDontSee('Nilai / Entri');
}

public function test_halaman_detail_memilih_item_dari_query_lihat_semua(): void
{
    $item = MonitoringItem::create([
        'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
        'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
        'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
    ]);

    $this->actingAs($this->manager)
        ->get(route('monitoring.index', ['item' => $item->slug]))
        ->assertOk()
        ->assertSee('JP Tahunan');
}
```

Tambahkan di `MonitoringDashboardTest.php`:

```php
public function test_tautan_lihat_semua_mengarah_ke_detail_item(): void
{
    $user = User::factory()->create(['username' => 'pemantau_lihat_semua']);
    $user->givePermissionTo('monitoring.view');

    Livewire::actingAs($user)
        ->test(MonitoringCards::class)
        ->assertSeeHtml('href="'.e(route('monitoring.index', ['item' => $this->item->slug])).'"');
}
```

Catatan: sesuaikan nama properti item fixture pada `MonitoringDashboardTest` (mis. `$this->item`/`$this->documentItem`) dengan yang benar-benar ada di file sebelum menjalankan.

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter="test_item_angka_tidak_menampilkan_kolom_nilai_atau_entri|test_tautan_lihat_semua_mengarah_ke_detail_item"`
Expected: FAIL — kolom `Nilai / Entri` dan `Belum ada entri.` masih dirender; nama entri masih tampil.

- [ ] **Step 3: Ubah view dan hapus `entryMap`**

Di `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`:
- Bungkus `<th class="px-5 py-3">{{ $this->selectedItem->isNumeric() ? 'Nilai / Entri' : 'Bukti Dokumen' }}</th>` dengan `@if(! $this->selectedItem->isNumeric()) ... @endif` sehingga untuk item angka tidak ada kolom detail.
- Bungkus seluruh `<td class="px-5 py-3">` yang berisi daftar dokumen/entri (mulai `@if($this->selectedItem->isDocument())`) dengan `@if(! $this->selectedItem->isNumeric()) ... @endif` (atau ubah kondisi dalam menjadi khusus item dokumen saja, sehingga blok entri numerik tidak dirender). Pastikan `<td>` Aksi tetap dirender untuk kedua jenis item.

Di `app/Livewire/Portal/Monitoring/MonitoringIndex.php`: hapus method `getEntryMapProperty()` yang tidak lagi dipakai.

- [ ] **Step 4: Jalankan test Task 1 dan test monitoring terkait**

Run: `php artisan test --filter="MonitoringDetailTest|MonitoringDashboardTest|MonitoringJpTest|MonitoringDocumentJpTest"`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/portal/monitoring/monitoring-index.blade.php app/Livewire/Portal/Monitoring/MonitoringIndex.php tests/Feature/MonitoringDetailTest.php tests/Feature/MonitoringDashboardTest.php
git commit -m "feat: ringkas tabel monitoring JP dengan menghapus kolom nilai/entri"
```

---

### Task 2: Regresi, dokumentasi PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambah bagian 9.23 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test app/Livewire/Portal/Monitoring/MonitoringIndex.php tests/Feature/MonitoringDetailTest.php tests/Feature/MonitoringDashboardTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah `### 9.23 Tabel Detail Monitoring JP Tanpa Kolom Nilai / Entri (Aditif — Desember 2026)`: tombol **Lihat semua** pada kartu monitoring tetap menuju `/monitoring?item=<slug>`; tabel pegawai untuk item angka/JP menghapus kolom **Nilai / Entri** beserta daftar entri dan teks "Belum ada entri.", menyisakan Pegawai, Tim, Status (badge + progres), dan Aksi; kolom **Bukti Dokumen** item dokumen tidak berubah; tabel usulan pending dan logika verifikasi tetap.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-ringkas-tabel-detail-monitoring-design.md docs/superpowers/plans/2026-12-16-ringkas-tabel-detail-monitoring.md
git commit -m "docs: catat ringkasan tabel monitoring JP"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
