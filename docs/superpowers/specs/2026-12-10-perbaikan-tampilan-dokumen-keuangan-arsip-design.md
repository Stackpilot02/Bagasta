# Desain: Perbaikan Tampilan Dokumen, Keuangan, dan Arsip

## Tujuan
Merapikan tiga tampilan portal tanpa menghapus data yang sudah ada dan tanpa menghilangkan kemampuan administrasi yang tidak diminta untuk dihapus.

## Ruang lingkup yang disetujui

### Kepegawaian — Dokumen Pegawai
- Saat modal dokumen dibuka, tampilkan daftar dokumen yang sudah diunggah sebagai tampilan utama.
- Form unggah tidak tampil otomatis.
- Tambahkan tombol **Tambah Dokumen** yang membuka form unggah.
- Tambahkan aksi **Edit** pada setiap dokumen.
- Edit digunakan untuk metadata: jenis, nomor, tanggal, masa berlaku, catatan, tautan, serta penggantian berkas secara opsional.
- Dokumen/file yang sudah ada tidak boleh dihapus atau diubah oleh perubahan tampilan ini. Penghapusan tetap tidak ditambahkan/diaktifkan sebagai bagian pekerjaan ini.

### Keuangan
- Pertahankan grafik dan data FA yang ada.
- Tandai kegiatan dengan realisasi di bawah 50% secara visual agar tiga kegiatan yang memicu notifikasi terlihat jelas.
- Hapus dari tampilan tab: **Rincian Kegiatan / Akun**, **Riwayat Revisi**, dan **Riwayat Realisasi**.
- Sisakan tampilan **Impor FA** dan daftar Excel yang sudah diunggah.
- Method, model, dan data lama tidak dihapus jika tidak diperlukan untuk tampilan.

### Arsip
- Pada menu Arsip, tampilkan langsung daftar **Semua Berkas**.
- Hilangkan tab/label **Arsip Dokumen** dan **Folder Dokumen** dari menu Arsip saja.
- Komponen folder dan tab pada modul lain tidak berubah.

## Pendekatan
Perubahan dilakukan terlokalisasi pada komponen Livewire dan view yang terkait. Validasi backend tetap dipertahankan. Test regresi akan memastikan dokumen lama tetap tampil, metadata dapat diedit, tab keuangan lama tidak tampil, serta menu Arsip hanya menampilkan daftar Semua Berkas.

## Batasan
Tidak ada migrasi database, perubahan dependency, penghapusan file dokumen, atau penghapusan data riwayat.
