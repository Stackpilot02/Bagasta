# Desain: Deteksi Header Impor FA Detail yang Fleksibel (2026-12-16)

## Intent dan mengapa

Import FA asli di menu Keuangan → Anggaran dan Realisasi menolak berkas `Laporan Fa Detail (16 Segmen) (51).xlsx` dengan pesan "Header laporan FA tidak dikenali". Berkas tersebut memakai judul `LAPORAN REALISASI SP2D TA 2026`, sedangkan kode hanya menerima `LAPORAN KETERSEDIAAN DANA DETAIL TA <tahun>`. Struktur, kolom, periode, dan isi berkas sama dengan berkas yang sudah berhasil diimpor. Pengguna menyatakan judul FA detail memang bisa berbeda-beda di beberapa kasus.

## Tujuan

- Terima berkas FA detail dengan variasi judul yang tetap jelas merupakan laporan FA, tanpa mengharuskan daftar whitelist diperbarui.
- Tetap tolak berkas yang bukan laporan FA detail atau yang tahun periodenya tidak sesuai.

## Non-goal / anti-goal

- Tidak mengubah format hasil ekstraksi, kolom angka, atau aturan baris `GG`/pengecualian.
- Tidak mengubah UI impor, skema database, route, atau library.
- Tidak menerima semua berkas Excel: struktur FA tetap wajib diverifikasi.

## Kendala

- Berkas contoh produksi: baris 0 `LAPORAN REALISASI SP2D TA 2026`, baris 2 `Periode Desember 2026`, baris 6 `Uraian | Pagu Revisi | Lock Pagu | Realisasi TA 2026 | SISA ANGGARAN`, baris 8 `JUMLAH SELURUHNYA`, baris 9+ kode `GG`/`GG.xxxx`; identik dengan berkas lama yang berhasil.
- `parseHeader()` saat ini menggabungkan 12 baris pertama menjadi satu string lalu mencocokkan judul persis dan tahun dari judul.

## Pendekatan yang dipertimbangkan

1. **Pola judul umum + struktur (dipilih):** judul pada baris awal harus memuat `LAPORAN`, kata kunci `REALISASI`/`KETERSEDIAAN DANA`/`FA`, serta tahun `TA <yyyy>`; tahun boleh diambil dari baris `Periode` bila judul tidak memuatnya. Penanda struktur (`Periode <Bulan> <tahun>`, `Pagu Revisi`, `SISA ANGGARAN`, `JUMLAH SELURUHNYA`, baris kode `GG`) tetap wajib. Varian baru otomatis diterima; penalaran dan validasi tahun tetap jelas.
2. **Whitelist judul:** lebih konservatif, tetapi setiap varian baru harus ditambahkan dan berkas pengguna tetap ditolak sampai kode diubah.
3. **Struktur saja:** paling longgar; berisiko menerima laporan keuangan lain dengan kolom serupa.

## Desain implementasi

- Ubah `ImportFaDetailAction::parseHeader()`:
  - Ambil baris judul pertama yang tidak kosong dari 12 baris awal.
  - Validasi judul: mengandung `LAPORAN` dan salah satu kata kunci `REALISASI`, `KETERSEDIAAN DANA`, atau `FA` (case-insensitive).
  - Tahun: pakai `TA <yyyy>` dari judul bila ada; jika tidak ada, pakai tahun pada `Periode <Bulan> <yyyy>`. Jika keduanya ada dan berbeda, tolak.
  - Pertahankan validasi periode (nama bulan dikenal dan tahun sama), kolom wajib `pagu revisi` + `sisa anggaran`, baris `JUMLAH SELURUHNYA`, dan keberadaan baris ringkasan `GG`.
  - Pertahankan pengecekan `expectedYear` dan seluruh perhitungan total.
- Tambah test regresi dengan fixture:
  - judul `LAPORAN REALISASI SP2D TA 2026` → impor berhasil;
  - judul `LAPORAN FA DETAIL TA 2026` → impor berhasil;
  - judul tidak dikenal (`BUKAN LAPORAN FA`) → tetap ditolak;
  - tahun di judul vs periode bertolak belakang → tetap ditolak;
  - berkas tanpa penanda struktur wajib → tetap ditolak.

## Yang tersisa untuk implementasi

- Terapkan perubahan pada `ImportFaDetailAction`, jalankan `FaImportTest` + suite penuh, Pint, build, lalu verifikasi dengan berkas `(51).xlsx` pada lingkungan lokal terisolasi sebelum integrasi/deploy.
