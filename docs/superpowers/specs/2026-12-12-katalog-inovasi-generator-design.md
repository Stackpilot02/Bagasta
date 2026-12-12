# Desain: Katalog Inovasi di BAGASTA Generator

## Tujuan
BAGASTA Generator berubah dari satu halaman form lembur menjadi katalog akses inovasi. Pengguna melihat kartu-kartu inovasi dalam tiga tab dan dapat membuka web tujuan dengan satu klik. Kartu dikelola admin tanpa deploy.

## Bentuk Tampilan

```text
BAGASTA Generator
[ Inovasi Internal ] [ Inovasi Eksternal ] [ Inovasi Pusat ]

┌──────────────────────┐  ┌──────────────────────┐
│ [ikon]      INTERNAL │  │ [ikon]      INTERNAL │
│ Generator Lembur     │  │ Nama Inovasi         │
│ Deskripsi singkat    │  │ Deskripsi singkat    │
│ Buka ↗               │  │ Buka ↗               │
└──────────────────────┘  └──────────────────────┘
```

- Tiga tab tetap: `internal`, `external`, `pusat`.
- Satu kartu per inovasi; seluruh kartu dapat diklik dan membuka URL di tab baru (`target="_blank"`, `rel="noopener noreferrer"`).
- Kartu memakai ikon Heroicon dan warna aksen yang dipilih admin.
- Kartu **Generator Lembur** tampil tetap di tab Inovasi Internal dan mengarah ke form lembur yang sudah ada (`generator.overtime`). Kartu ini bukan data database.
- Pengguna dengan `generator.manage` melihat tombol tambah, edit, aktif/nonaktif, dan hapus. Kartu nonaktif hanya terlihat oleh pengelola.
- Pengguna tanpa `generator.use` maupun `generator.manage` mendapat 403.

## Data

Tabel `innovations`:

| Kolom | Tipe | Aturan |
|---|---|---|
| `category` | string | wajib, salah satu `internal`, `external`, `pusat` |
| `title` | string(150) | wajib |
| `description` | string(500) | opsional |
| `url` | string(500) | wajib, hanya `http://` atau `https://` |
| `icon` | string(60) | wajib, dari daftar Heroicon yang diizinkan |
| `accent` | string(20) | wajib, salah satu `blue`, `green`, `orange`, `purple`, `red` |
| `sort_order` | integer | default 0; urutan tampil lalu `id` |
| `is_active` | boolean | default true |

Ikon dan warna aksen memakai whitelist agar nilai tak dikenal tidak merusak tampilan. Daftar ikon dan label kategori ditempatkan di satu kelas pendukung.

## Keputusan

- **Opsi 2 dipilih pengguna:** kartu disimpan di database dan dikelola admin. Opsi kartu statis di kode ditolak karena perubahan isi akan selalu butuh deploy.
- **Gambar cover unggahan ditolak pengguna:** gaya kartu memakai ikon + warna aksen; tidak ada penyimpanan berkas baru.
- Permission tidak ditambah. `generator.use` untuk melihat, `generator.manage` untuk mengelola — keduanya sudah ada di RBAC dan sudah dimiliki Admin Persuratan/Arsip, Admin Dokumentasi, dan Super Admin.
- Form lembur dipertahankan: route `generator.overtime` tidak berubah, hanya judul halamannya menjadi "Generator Lembur" dan aksesnya lewat kartu.
- Sidebar "BAGASTA Generator" diarahkan ke katalog baru (`generator.index`).
- Tidak ada pencarian, pagination, atau unggah gambar pada versi ini.

## Non-tujuan
- Tidak mengubah mesin pembuatan DOCX lembur.
- Tidak menambah permission atau role baru.
- Tidak membuat halaman admin terpisah; pengelolaan dilakukan langsung dari katalog.
- Tidak menyentuh modul Arsip/Pusat Dokumen.
