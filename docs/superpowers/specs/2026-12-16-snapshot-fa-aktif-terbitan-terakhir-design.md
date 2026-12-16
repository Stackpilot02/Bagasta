# Desain: Snapshot FA Aktif = Terbitan Terakhir, Hapus Aksi "Jadikan Aktif" (2026-12-16)

## Intent dan mengapa

Pengguna melihat tabel **Riwayat Impor FA** dengan banyak tombol **Jadikan aktif** pada baris berstatus `ARCHIVED` (versi 1, 3, 4, 5, 8) sehingga membingungkan. Pengguna mengusulkan aturan sederhana: snapshot yang diterbitkan terakhir kali adalah yang aktif. Sistem saat ini sudah mengarsipkan snapshot lama dan menjadikan snapshot baru `PUBLISHED` setiap kali menerbitkan; tombol **Jadikan aktif** hanya untuk mengaktifkan ulang arsip secara manual dan itu yang ingin dihilangkan.

## Tujuan

- Menghapus tombol **Jadikan aktif** dari tabel riwayat impor FA dan menghapus aksi `activate()` pada `FaImportManager`.
- Snapshot aktif tetap ditentukan oleh `BudgetFaImport::activeForYear()`: baris `PUBLISHED` terbaru (berdasarkan `published_at`) untuk tahun terpilih.
- Menerbitkan snapshot baru tetap otomatis mengarsipkan snapshot `PUBLISHED` sebelumnya dan menjadikan snapshot baru `PUBLISHED` (perilaku yang sudah ada).
- Snapshot arsip tetap dapat dilihat (**Lihat**) dan diduplikasi (**Duplikat**); versi lama dapat dipakai lagi dengan menduplikasi menjadi draf lalu menerbitkannya.

## Non-goal / anti-goal

- Tidak mengubah skema database, route, dependency, atau status yang tersimpan (`draft`, `published`, `archived`).
- Tidak menghapus data snapshot lama; riwayat tetap utuh.
- Tidak mengubah aturan duplikat, simpan draf, atau validasi terbit.
- Tidak mengubah label status lain di tabel riwayat.

## Kendala

- Data produksi sudah konsisten: satu snapshot `PUBLISHED` per tahun; tidak perlu migrasi data.
- Test lama `test_duplikat_dan_aktivasi_tidak_menimpa_riwayat` masih memanggil `activate()` dan perlu diubah agar mencerminkan aturan baru.
- `publish()` saat ini memakai status `PUBLISHED` untuk mengarsipkan snapshot lama; perilaku ini sudah dipertahankan.

## Pendekatan yang dipertimbangkan

1. **Hapus tombol dan aksi `activate()` (dipilih):** paling sederhana, menghilangkan kebingungan, dan aturan "terbitan terakhir = aktif" sudah dijamin oleh `activeForYear()` + `publish()`.
2. **Sembunyikan tombol saja, method tetap ada:** permukaan serangan/aksi tak terpakai masih ada dan tidak menjawab kekhawatiran kebingungan pada data lama.
3. **Tentukan aktif murni dari `published_at` tanpa status:** perubahan lebih besar, tidak perlu karena status `PUBLISHED` sudah tunggal per tahun.

## Desain implementasi

- `FaImportManager`: hapus method `activate()`.
- `fa-import-manager.blade.php`: hapus tombol **Jadikan aktif** pada kolom Aksi untuk baris `archived`; sisakan **Lihat** dan **Duplikat**.
- Test:
  - Tabel riwayat tidak menampilkan teks "Jadikan aktif" untuk snapshot arsip.
  - Menerbitkan snapshot baru mengarsipkan yang lama dan `activeForYear()` mengembalikan snapshot baru.
  - Aksi `activate` tidak lagi tersedia (method tidak ada).
  - Sesuaikan `test_duplikat_dan_aktivasi_tidak_menimpa_riwayat` menjadi fokus duplikat + terbit tanpa aktivasi manual.

## Yang tersisa untuk implementasi

- Terapkan perubahan pada `FaImportManager`, view riwayat, dan test; jalankan `FaImportTest`, suite penuh, Pint, build, lalu review independen sebelum integrasi/deploy.
