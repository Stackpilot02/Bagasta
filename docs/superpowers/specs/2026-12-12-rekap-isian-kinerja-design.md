# Desain: Rekap Isian Terisi di Halaman Kinerja

## Tujuan
Pengguna dapat melihat isian kinerja yang sudah dibuat pada suatu periode tanpa harus memilih Sasaran Strategis, IKU, lalu RO terlebih dahulu.

## Bentuk
Bagian **Rekap Isian Terisi** di bawah bagian "Kinerja Berbasis Rincian Output (RO)":

```text
Rekap Isian Terisi — TW 4 2026

IKU 01 · Persentase data statistik berkualitas
RO 2903 · Dokumen ...   PIC: A   Kegiatan 3 · Kendala 1 · Solusi 0 · Tindak Lanjut 0 · RTL 0   [Buka RO]
```

- Satu baris per RO, hanya RO yang memiliki isian.
- Setiap jenis isian menampilkan jumlahnya, termasuk angka 0, agar terlihat mana yang belum diisi.
- Tombol **Buka RO** menyetel Sasaran Strategis + IKU dan menggulir ke kartu RO tersebut.
- Rekap mengikuti filter Tahun, Triwulan, dan Ketua Tim; filter Sasaran/IKU hanya mempersempit bila dipilih.

## Keputusan
- Rekap cukup jumlah per jenis isian, tanpa cuplikan teks isian (diputuskan pengguna).
- Data memakai query dasar yang sama dengan daftar kartu RO, diekstrak agar tidak ada duplikasi aturan akses.
- Dikelompokkan per IKU di tampilan; RO tanpa isian tidak muncul.
- Penyuaraan label singkat jenis isian ditempatkan di `PerformanceOutputEntryType` agar daftar jenis tetap satu sumber.

## Non-tujuan
- Tidak menambah halaman baru.
- Tidak mengubah aturan ekspor Word/Excel.
- Tidak mengubah alur pengisian maupun hak akses.
