# Desain Restrukturisasi Kinerja Berbasis Rincian Output (RO)

Tanggal: 11 Desember 2026
Status: Diimplementasikan pada branch `feat/kinerja-ro` (menunggu review PR)

## Tujuan

Menyesuaikan modul Kinerja Pegawai dengan alur kerja rapat: satu Sasaran Strategis memiliki satu atau lebih IKU yang valid; satu IKU memiliki satu atau lebih Rincian Output (RO); setiap RO memiliki daftar pengisian terpisah untuk kegiatan, kendala, solusi, tindak lanjut, dan rencana tindak lanjut triwulan sebelumnya.

## Struktur bisnis

```text
Periode kerja (tahun, triwulan, Ketua Tim)
└── Sasaran Strategis
    └── IKU
        └── RO
            ├── Kegiatan (banyak baris)
            ├── Kendala (banyak baris)
            ├── Solusi (banyak baris)
            ├── Tindak lanjut (banyak baris)
            └── Rencana tindak lanjut triwulan sebelumnya (banyak baris)
```

Pemilihan Sasaran Strategis memfilter IKU. Pemilihan IKU memuat RO yang memiliki relasi valid ke IKU. Pengguna tidak dapat memasangkan Sasaran Strategis, IKU, dan RO yang tidak memiliki relasi master.

## Aturan pengisian

1. Pengguna memilih tahun, triwulan, Ketua Tim, Sasaran Strategis, dan IKU.
2. Sistem menampilkan RO yang melekat pada IKU.
3. Setiap RO menjadi unit kerja tersendiri.
4. Setiap unit RO memiliki daftar baris dinamis untuk lima jenis isian:
   - kegiatan;
   - kendala;
   - solusi;
   - tindak lanjut;
   - rencana tindak lanjut triwulan sebelumnya.
5. Setiap baris mendukung tambah, edit, lihat, hapus, pengurutan, dan bukti gambar.
6. Setiap RO memiliki tepat satu PIC yang dipilih dari data pegawai.
7. Setiap RO memiliki satu batas waktu rencana tindak lanjut berupa tanggal.
8. Rencana tindak lanjut triwulan sebelumnya diisi manual oleh pengguna. Sistem tidak menyalin otomatis dari triwulan sebelumnya karena pengisian saat ini berada di Triwulan IV; penyalinan otomatis dapat dipertimbangkan untuk periode berikutnya.
9. Data langsung tersedia setelah disimpan; tidak ada workflow submit, approve, final, atau revisi status.

## Ekspor

Ekspor dilakukan pada tingkat **RO dan jenis isian**, bukan seluruh RO sekaligus.

- Beberapa baris Kegiatan pada satu RO dapat diekspor menjadi satu file Word.
- Beberapa baris Kendala pada satu RO dapat diekspor menjadi satu file Word.
- Beberapa baris Solusi pada satu RO dapat diekspor menjadi satu file Word.
- Beberapa baris Tindak Lanjut pada satu RO dapat diekspor menjadi satu file Word.
- Beberapa baris Rencana Tindak Lanjut Triwulan Sebelumnya pada satu RO dapat diekspor menjadi satu file Word.
- Bukti gambar untuk isi yang diekspor ditanamkan ke Word jika memungkinkan.
- Paket ZIP opsional berisi file Word hasil ekspor dan seluruh bukti yang terkait dengan RO dan jenis isian tersebut.

Nama file harus memuat tahun, triwulan, kode RO, dan jenis isian agar tidak tertukar.

## Bukti gambar

Bukti melekat pada setiap baris isian, bukan hanya pada RO. Pengguna dapat mengunggah satu atau beberapa gambar, melihat, dan menghapus bukti sesuai hak akses. File non-gambar mengikuti aturan penerimaan berkas yang sudah berlaku jika tetap dipertahankan oleh implementasi.

## Perubahan data

Implementasi menggunakan struktur ter-normalisasi dan migration baru. Master yang dibutuhkan:

- RO yang berelasi ke IKU;
- item isian RO dengan tipe isian;
- bukti item isian;
- PIC RO;
- batas waktu tindak lanjut RO.

Data lama `performance_entries` tidak langsung dihapus. Strategi migrasi atau kompatibilitas data lama harus ditetapkan sebelum implementasi agar riwayat yang sudah ada tetap dapat dibaca atau diekspor.

## Keputusan final

1. Satu RO memiliki satu PIC.
2. Rencana tindak lanjut triwulan sebelumnya diisi manual, tanpa penyalinan otomatis, karena pengisian saat ini berada di Triwulan IV.
3. Batas waktu rencana tindak lanjut berupa satu tanggal pada tingkat RO.
4. Ekspor dilakukan per RO dan jenis isian; beberapa baris digabung menjadi satu file Word.
5. ZIP bersifat opsional dan juga dibatasi pada RO serta jenis isian yang diekspor.
