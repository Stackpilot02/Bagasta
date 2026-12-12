# Desain: Pengecualian File Transaksional dari Arsip

## Tujuan
Menu Arsip tidak menampilkan file transaksi/hasil kerja dari Keuangan → Realisasi Anggaran maupun Kinerja → Sasaran dan Realisasi. File yang diunggah ke Folder Dokumen Keuangan atau Kinerja tetap tampil di Arsip.

## Pendekatan
Filter menggunakan relasi yang sudah ada: file dengan `source_module` `keuangan` atau `kinerja` dikecualikan hanya jika tidak memiliki relasi `module_documents`. Ini mempertahankan folder dokumen sebagai pengecualian yang diizinkan, tanpa migrasi atau perubahan sumber file. Pendekatan pengubahan `source_module` dan kolom baru `is_archivable` tidak dipilih karena berisiko pada data/label atau memerlukan migrasi.

## Cakupan dan batasan
- Hanya mengubah daftar file pada File Library menu Arsip.
- Keuangan/Realisasi dan Kinerja/Sasaran & Realisasi: tidak tampil di Arsip.
- Keuangan/Folder Dokumen dan Kinerja/Folder Dokumen: tampil di Arsip.
- File modul lain dan file yang memang berasal dari Arsip mengikuti perilaku saat ini.
- Tidak menghapus atau memindahkan berkas dari modul asal.
