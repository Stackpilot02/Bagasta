# Desain: Pembaruan Logo dan Favicon BAGASTA (2026-12-16)

## Intent dan mengapa

Pengguna menyediakan aset baru di root repo: `Logo_bagastanew.png` (logo horizontal 2172×724, latar putih, ikon + tulisan "bagasta Bagian Umum Sentral Informasi dan Data") dan `Faveicon_bagastanew.png` (ikon persegi 1254×1254, latar transparan). Aset brand di aplikasi perlu diperbarui agar logo dan favicon memakai identitas baru.

## Tujuan

- Ikon persegi dari `Faveicon_bagastanew.png` menggantikan seluruh aset ikon/favicon:
  - `public/images/brand/bagasta-icon.png` (512×512 PNG transparan)
  - `public/apple-touch-icon.png` (180×180 PNG, latar putih agar tampil baik di iOS)
  - `public/favicon.ico` (multi-ukuran 16/32/48 px)
- Logo horizontal dari `Logo_bagastanew.png` disimpan sebagai `public/images/brand/bagasta-logo.png` (dioptimalkan, lebar maksimal ±1200 px) dan juga menggantikan `public/logo_bagasta.png` (path lama yang belum dipakai UI).
- Halaman login memakai logo horizontal baru di panel kiri (di dalam kotak putih) menggantikan blok ikon persegi + teks BAGASTA/tagline; kartu login kanan tetap memakai ikon persegi baru.
- Sidebar dan header mobile tetap memakai ikon persegi (`bagasta-icon.png`) yang kini bergambar ikon baru.

## Non-goal / anti-goal

- Tidak mengubah tata letak sidebar, header, atau warna tema.
- Tidak menambah library/dependency baru.
- Tidak mengubah skema database, route, atau logika aplikasi.

## Kendala

- Logo baru berlatar putih (tidak transparan), sehingga di panel login yang berlatar gradien gelap harus ditempatkan dalam kotak putih.
- Favicon perlu format `.ico`; akan dibuat dari PNG dengan Pillow (atau alat gambar yang tersedia) dan diverifikasi ukurannya.
- Browser dapat meng-cache favicon/logo lama; tautan aset di layout/login diberi query versi (`?v=2`) agar diperbarui.

## Pendekatan yang dipertimbangkan

1. **Ikon persegi untuk UI + logo horizontal di login (dipilih):** memanfaatkan aset sesuai bentuknya; ikon persegi terbaca jelas di ruang kecil, logo horizontal terbaca di panel login yang lebar.
2. **Logo horizontal di sidebar & login:** mengganti ikon + teks BAGASTA di sidebar; berisiko terlalu kecil/tidak terbaca di lebar sidebar 252 px dan mengubah tinggi header.
3. **Ganti file aset saja:** paling kecil, tetapi logo horizontal tidak tampil di UI mana pun.

## Desain implementasi

- Salin/olah `F:\dev1\Bagasta\Faveicon_bagastanew.png` dan `Logo_bagastanew.png` ke aset `public/` di worktree (jangan mengubah repo utama `F:\dev1\Bagasta`).
- `resources/views/auth/login.blade.php`: blok brand panel kiri memakai `<img src="{{ asset('images/brand/bagasta-logo.png') }}?v=2" ...>` dalam kotak putih; tambahkan `?v=2` pada tautan favicon/apple-touch-icon/ikon.
- `resources/views/components/layouts/portal.blade.php`: tambahkan `?v=2` pada tautan ikon/favicon agar cache browser diperbarui.
- Test: feature test halaman login memuat `images/brand/bagasta-logo.png` dan tautan favicon/ikon baru; verifikasi berkas aset ada dan dimensinya benar (512, 180, 32, logo PNG valid).
- PRD ditambah catatan aditif (9.21).

## Yang tersisa untuk implementasi

- Buat aset, ubah view, tambah test, jalankan suite penuh + Pint + build, review independen, lalu integrasi/deploy.
