# Desain: Ringkas Tabel Detail Monitoring JP dan Pastikan Tautan "Lihat semua" (2026-12-16)

## Intent dan mengapa

Kartu monitoring di Dashboard menampilkan tombol **Lihat semua** yang sudah mengarah ke halaman detail `/monitoring?item=<slug>` (Gambar 1 → Gambar 2). Pada halaman detail untuk item angka (JP), kolom **Nilai / Entri** menampilkan daftar panjang entri/sertifikat per pegawai (`Workshop ... · 5 JP`, dst.) sehingga baris tabel membengkak ketika banyak pegawai mengunggah sertifikat. Pengguna meminta kolom **Nilai / Entri** pada monitoring JP dihapus, tetap memakai halaman detail yang ada, dan hanya bagian itu yang dihapus (kolom **Bukti Dokumen** pada item dokumen tidak diubah).

## Tujuan

- Tautan **Lihat semua** pada setiap kartu monitoring tetap membuka `/monitoring?item=<slug>` dan item sesuai slug langsung terpilih (sudah ada; dikunci dengan test).
- Untuk item monitoring bertipe **angka** (mis. JP Tahunan), kolom **Nilai / Entri** beserta `Belum ada entri.` dan daftar entri dihapus dari tabel pegawai; tabel menampilkan **Pegawai**, **Tim**, **Status**, dan **Aksi**.
- Informasi penting tetap ada di kolom **Status**: badge Sudah/Belum, progres angka (mis. `53 / 20 JP`), keterangan menunggu verifikasi, dan "Dikoreksi manual". Aksi **Tambah entri** tetap tersedia.
- Item bertipe **dokumen** tidak berubah: kolom **Bukti Dokumen** berisi tautan dokumen dan aksi **Koreksi** tetap tampil.
- Tabel usulan menunggu verifikasi di atas tabel pegawai tidak berubah.

## Non-goal / anti-goal

- Tidak membuat route/halaman dashboard baru; halaman `/monitoring` yang ada tetap menjadi tujuan **Lihat semua**.
- Tidak menghapus kolom **Bukti Dokumen** milik item dokumen.
- Tidak mengubah logika perhitungan, usulan JP, verifikasi, koreksi, atau tambah entri; tidak menghapus data entri.
- Tidak mengubah kartu monitoring di Dashboard.

## Kendala

- Tombol hapus entri manual (`deleteEntry`) saat ini berada di dalam daftar entri pada kolom Nilai / Entri; setelah kolom dihapus, tombol itu tidak lagi tampil di UI. Aksi `deleteEntry` tetap dipertahankan untuk kompatibilitas/test dan tidak dihapus.
- Properti terhitung `entryMap` menjadi tidak terpakai di view sehingga dapat dihapus agar tidak ada query sia-sia; `documentMap` tetap dipakai item dokumen.
- Tabel usulan pending tetap menampilkan judul kegiatan (bukan bagian tabel pegawai), sehingga test harus membedakan keduanya.

## Pendekatan yang dipertimbangkan

1. **Hapus kolom Nilai / Entri hanya untuk item angka (dipilih):** sesuai permintaan pengguna; tabel JP ringkas, item dokumen tetap informatif dengan tautan bukti.
2. **Hapus kolom detail untuk semua item:** akan menghilangkan tautan **Bukti Dokumen** yang masih dipakai item dokumen.
3. **Pindahkan daftar ke modal detail:** menambah UI baru yang tidak diminta.

## Desain implementasi

- `resources/views/livewire/portal/monitoring/monitoring-index.blade.php`: untuk `isNumeric()` jangan render `<th>Nilai / Entri</th>` dan `<td>` daftar entri; untuk item dokumen kolom `<th>Bukti Dokumen</th>` dan `<td>` daftar dokumen tetap seperti sekarang. Bila `isNumeric()`, tabel cukup Pegawai, Tim, Status, Aksi.
- `app/Livewire/Portal/Monitoring/MonitoringIndex.php`: hapus properti terhitung `entryMap` (tidak lagi dipakai); pertahankan `documentMap`, `deleteEntry`, dan aksi lain.
- Test:
  - Item numerik: tabel pegawai tidak menampilkan header `Nilai / Entri`, teks `Belum ada entri.`, maupun judul entri (mis. `Workshop Manual JP`); nama pegawai dan progres `8 / 20 JP` tetap tampil.
  - Item dokumen: header `Bukti Dokumen` dan judul dokumen tetap tampil.
  - Tautan **Lihat semua** di kartu Dashboard mengarah ke `/monitoring?item=<slug>` dan halaman tersebut memilih item sesuai slug.
- PRD ditambah catatan aditif (9.23).

## Yang tersisa untuk implementasi

- Ubah komponen/view, sesuaikan/tambah test, jalankan suite penuh + Pint + build, review independen, lalu integrasi/deploy.
