# Pembaruan Logo dan Favicon BAGASTA — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti logo dan favicon BAGASTA dengan aset baru: ikon persegi dari `Faveicon_bagastanew.png` untuk ikon/favicon, dan logo horizontal dari `Logo_bagastanew.png` di panel kiri halaman login.

**Architecture:** Aset sumber ada di `F:\dev1\Bagasta\` (repo utama, tidak diubah). Aset diolah dengan Python Pillow ke `public/images/brand/bagasta-icon.png` (512), `public/apple-touch-icon.png` (180), `public/favicon.ico` (16/32/48), `public/images/brand/bagasta-logo.png` (maks. lebar 1200), dan `public/logo_bagasta.png`; view login/layout memakai path baru dengan query `?v=2`, lalu ditambah test.

**Tech Stack:** Laravel 13 Blade, PHPUnit 12.5, Python 3 + Pillow 11, Tailwind 4 (Vite).

**Spec:** `docs/superpowers/specs/2026-12-16-logo-favicon-baru-design.md`

## Global Constraints

- Jangan mengubah isi repo utama `F:\dev1\Bagasta`; hanya baca dua berkas sumber.
- Tanpa library/dependency baru di composer/npm; pengolahan gambar memakai Pillow yang sudah terpasang.
- Sidebar dan header mobile tetap memakai ikon persegi `bagasta-icon.png`.
- Logo horizontal berlatar putih ditempatkan dalam kotak putih di panel kiri login (panel berlatar gradien gelap).
- Tambahkan `?v=2` pada tautan aset brand agar cache browser diperbarui.
- Komentar, pesan commit, dan dokumentasi Bahasa Indonesia.
- Sebelum integrasi: `php artisan test`, `vendor/bin/pint --test` (file PHP yang diubah), dan `npm run build` harus lulus.

## Review Focus

- Aset hasil olahan benar-benar gambar baru dan berdimensi tepat → test `test_aset_brand_tersedia_dan_berdimensi_benar` di Task 1.
- Halaman login menampilkan logo horizontal dan tautan ikon/favicon berversi → test `test_halaman_login_memakai_logo_dan_favicon_baru` di Task 1.
- Ikon persegi tetap dipakai di login card/sidebar → path `images/brand/bagasta-icon.png?v=2` tetap ada di layout/login.
- Logo horizontal tidak pecah/gepeng (rasio 3:1) dan muat di panel login → atribut width/height serta class object-contain di Task 1.
- Aset lama `public/logo_bagasta.png` ikut diperbarui agar tidak menyesatkan → dicek di test Task 1.

---

### Task 1: Buat aset brand baru dan perbarui halaman login

**Files:**
- Modify: `public/images/brand/bagasta-icon.png`
- Modify: `public/apple-touch-icon.png`
- Modify: `public/favicon.ico`
- Modify: `public/logo_bagasta.png`
- Create: `public/images/brand/bagasta-logo.png`
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/components/layouts/portal.blade.php`
- Test: `tests/Feature/BrandAssetTest.php` (baru)

**Interfaces:**
- Consumes: berkas `F:\dev1\Bagasta\Faveicon_bagastanew.png` dan `F:\dev1\Bagasta\Logo_bagastanew.png` (sudah ada).
- Produces: aset publik di path di atas; view login/layout memakai `asset('images/brand/bagasta-logo.png').'?v=2'`, `asset('images/brand/bagasta-icon.png').'?v=2'`, `asset('favicon.ico').'?v=2'`, `asset('apple-touch-icon.png').'?v=2'`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/BrandAssetTest.php`:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandAssetTest extends TestCase
{
    public function test_halaman_login_memakai_logo_dan_favicon_baru(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('images/brand/bagasta-logo.png?v=2', false)
            ->assertSee('images/brand/bagasta-icon.png?v=2', false)
            ->assertSee('favicon.ico?v=2', false)
            ->assertSee('apple-touch-icon.png?v=2', false);
    }

    public function test_aset_brand_tersedia_dan_berdimensi_benar(): void
    {
        foreach (['images/brand/bagasta-icon.png' => [512, 512], 'apple-touch-icon.png' => [180, 180]] as $path => [$width, $height]) {
            $this->assertFileExists(public_path($path));
            $size = getimagesize(public_path($path));
            $this->assertNotFalse($size);
            $this->assertSame($width, $size[0], $path);
            $this->assertSame($height, $size[1], $path);
        }

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('images/brand/bagasta-logo.png'));
        $this->assertFileExists(public_path('logo_bagasta.png'));

        $logo = getimagesize(public_path('images/brand/bagasta-logo.png'));
        $this->assertNotFalse($logo);
        $this->assertSame(1200, $logo[0]);
        $this->assertSame(400, $logo[1]);
    }
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal**

Run: `php artisan test --filter=BrandAssetTest`
Expected: FAIL — halaman login belum memuat `bagasta-logo.png?v=2` dan aset lama belum berdimensi baru (logo lama 1254×1254, logo baru belum ada).

- [ ] **Step 3: Olah dan salin aset dengan Python Pillow**

Simpan skrip sementara di luar repo (mis. `C:\Users\lenovo\AppData\Local\Temp\opencode\buat_aset_brand.py`) lalu jalankan:

```python
from PIL import Image

ROOT = r"C:\Users\lenovo\.local\share\opencode\worktree\777938\feat\kinerja-ro\public"
SRC = r"F:\dev1\Bagasta"
icon = Image.open(rf"{SRC}\Faveicon_bagastanew.png").convert("RGBA")
logo = Image.open(rf"{SRC}\Logo_bagastanew.png").convert("RGB")

icon.resize((512, 512), Image.LANCZOS).save(rf"{ROOT}\images\brand\bagasta-icon.png", optimize=True)

apple = Image.new("RGB", (180, 180), (255, 255, 255))
apple.paste(icon.resize((180, 180), Image.LANCZOS), (0, 0), icon.resize((180, 180), Image.LANCZOS))
apple.save(rf"{ROOT}\apple-touch-icon.png", optimize=True)

icon.save(rf"{ROOT}\favicon.ico", format="ICO", sizes=[(16, 16), (32, 32), (48, 48)])

logo_baru = logo.resize((1200, 400), Image.LANCZOS)
logo_baru.save(rf"{ROOT}\images\brand\bagasta-logo.png", optimize=True)
logo_baru.save(rf"{ROOT}\logo_bagasta.png", optimize=True)
```

- [ ] **Step 4: Perbarui halaman login**

Di `resources/views/auth/login.blade.php`:
- Ganti tiga tautan head menjadi berversi:
  - `{{ asset('images/brand/bagasta-icon.png') }}?v=2`
  - `{{ asset('favicon.ico') }}?v=2`
  - `{{ asset('apple-touch-icon.png') }}?v=2`
- Ganti blok brand panel kiri (div `flex items-center gap-3` berisi kotak ikon h-11 w-11 + teks BAGASTA + tagline) menjadi:

```blade
<div class="inline-flex max-w-full items-center rounded-2xl bg-white px-4 py-3 shadow-lg shadow-bps-blue-900/20 ring-1 ring-white/40">
  <img src="{{ asset('images/brand/bagasta-logo.png') }}?v=2" alt="Logo BAGASTA" width="192" height="64" class="h-16 w-auto max-w-[230px] object-contain" />
</div>
<p class="mt-3 text-sm text-bps-blue-100">Satu Portal, Semua Layanan</p>
```

- Ganti ikon kecil kartu login kanan menjadi `{{ asset('images/brand/bagasta-icon.png') }}?v=2`.

- [ ] **Step 5: Perbarui layout portal**

Di `resources/views/components/layouts/portal.blade.php`:
- Tambahkan `?v=2` pada tiga tautan head (`bagasta-icon.png`, `favicon.ico`, `apple-touch-icon.png`).
- Tambahkan `?v=2` pada dua `<img src="{{ asset('images/brand/bagasta-icon.png') }}?v=2" ...>` (sidebar dan header mobile).

- [ ] **Step 6: Jalankan test Task 1 dan pastikan lulus**

Run: `php artisan test --filter=BrandAssetTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add public/images/brand/bagasta-icon.png public/images/brand/bagasta-logo.png public/apple-touch-icon.png public/favicon.ico public/logo_bagasta.png resources/views/auth/login.blade.php resources/views/components/layouts/portal.blade.php tests/Feature/BrandAssetTest.php
git commit -m "feat: perbarui logo dan favicon BAGASTA"
```

---

### Task 2: Regresi, dokumentasi PRD, build, dan review

**Files:**
- Modify: `PRD.md` (tambah bagian 9.21 secara aditif)

**Interfaces:**
- Consumes: hasil Task 1.

- [ ] **Step 1: Jalankan suite penuh dan Pint**

Run:
```bash
php artisan test
vendor/bin/pint --test tests/Feature/BrandAssetTest.php
```
Expected: PASS dan Pint lulus.

- [ ] **Step 2: Catat PRD secara aditif**

Tambah bagian `### 9.21 Pembaruan Logo dan Favicon BAGASTA (Aditif — Desember 2026)` yang menjelaskan sumber aset (`Faveicon_bagastanew.png` → ikon 512/apple-touch 180/favicon.ico multi-size; `Logo_bagastanew.png` → `bagasta-logo.png` 1200×400 dan `logo_bagasta.png`), logo horizontal di panel kiri login dalam kotak putih, sidebar/header mobile tetap ikon persegi, query `?v=2` untuk cache busting, tanpa perubahan skema/route/dependency.

- [ ] **Step 3: Commit dokumentasi**

```bash
git add PRD.md docs/superpowers/specs/2026-12-16-logo-favicon-baru-design.md docs/superpowers/plans/2026-12-16-logo-favicon-baru.md
git commit -m "docs: catat pembaruan logo dan favicon BAGASTA"
```

- [ ] **Step 4: Build dan review**

```bash
npm run build
```
Expected: sukses. Jalankan fresh-context review seluruh diff, perbaiki temuan, jalankan ulang suite, lalu tanyakan pilihan merge/deploy ke user.
