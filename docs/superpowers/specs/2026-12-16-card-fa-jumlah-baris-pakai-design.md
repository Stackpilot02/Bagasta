# Desain: Card Keuangan Memakai Jumlah Baris FA Detail yang Dicentang Pakai (2026-12-16)

## Intent dan mengapa

Pengguna membandingkan tabel pratinjau FA detail (kolom `Pakai`) dengan card **Pagu Setelah Revisi**, **Realisasi**, dan **Sisa Anggaran** di menu Keuangan. Saat ini card memakai angka total tersimpan dari snapshot (`total_pagu`, `total_realisasi`, `total_sisa`) yang bisa berbeda dari penjumlahan baris yang dicentang `Pakai` (contoh produksi: total tersimpan 8.521.801.000 vs jumlah 18 baris aktif 9.202.127.000 karena `FAN.ZZ1` 680.326.000 ikut terhitung). Pengguna memilih card dihitung dari penjumlahan baris detail yang dicentang `Pakai` agar angka card selalu sama dengan yang terlihat di tabel.

## Tujuan

- Card dashboard Keuangan (dan dashboard eksekutif yang memakai `FaSummaryService`) menampilkan jumlah `pagu_revisi`, `realisasi_kumulatif`, `sisa`, `lock_pagu`, `realisasi_periode_lalu`, dan `realisasi_periode_ini` dari baris `is_included = true` pada snapshot published aktif.
- Persentase realisasi card dihitung dari `total_realisasi / total_pagu * 100` (2 desimal) — sama dengan tampilan `%` di tabel.
- Halaman pratinjau FA menampilkan ringkasan **Jumlah baris Pakai** (Pagu, Realisasi, Sisa, Persentase) yang ikut berubah saat checkbox `Pakai` diubah, sehingga mudah dicocokkan dengan card.

## Non-goal / anti-goal

- Tidak mendeteksi hierarki induk/anak secara otomatis; baris dobel diatur pengguna lewat checkbox `Pakai` (atau hapus baris).
- Tidak mengubah skema database, route, library, logika ekstraksi, maupun grafik realisasi (`chartData` tetap memakai baris `kegiatan` yang aktif seperti sebelumnya).
- Tidak mengubah input **Total** tersimpan di pratinjau (masih dipakai untuk draf/validasi terbit); hanya menambah ringkasan penjumlahan baris `Pakai`.

## Kendala

- `FaSummaryService::applyToSummary()` dipakai oleh `FinanceDashboard` dan `DashboardExecutive`; perubahan di satu tempat ini cukup.
- `is_included` bisa diubah/di-uncheck di draf; snapshot published aktif sudah otomatis punya minimal satu baris aktif (validasi terbit), tetapi data lama bisa saja tidak punya baris aktif.
- Card di dashboard memakai angka bulat/2 desimal melalui `number_format`, jadi tipe data tetap `float`.

## Pendekatan yang dipertimbangkan

1. **Hitung saat render di `FaSummaryService` (dipilih):** jumlahkan baris aktif snapshot aktif langsung di `applyToSummary()`. Selalu sinkron dengan baris, tanpa migrasi/data lama, dan otomatis berlaku untuk dashboard eksekutif.
2. **Simpan ulang total saat save/terbit:** menambah perhitungan di `saveDraft()/publish()` dan perlu backfill snapshot lama; card tetap membaca kolom tersimpan. Lebih banyak titik rawan tidak sinkron bila baris berubah tanpa simpan.
3. **Hitung di JavaScript:** tidak cocok karena card juga dipakai dashboard eksekutif dan perlu data server.

## Desain implementasi

- `FaSummaryService::applyToSummary()`:
  - Ambil `$rows = $import->rows->where('is_included', true)`.
  - Bila `$rows` kosong, pakai `$import->totals()` seperti perilaku lama (fallback agar card tidak tiba-tiba nol untuk snapshot lama tanpa baris aktif).
  - Selain itu hitung `total_pagu`, `total_realisasi`, `total_sisa`, `total_lock`, `total_realisasi_lalu`, `total_realisasi_ini`, dan `total_persentase` dari penjumlahan baris; `total_persentase = total_pagu > 0 ? round(total_realisasi / total_pagu * 100, 2) : 0.0`.
  - Petakan ke `$summary` yang sama (`current_ceiling`, `total_realizations`, `remaining_budget`, `realization_percentage`, `fa_lock`, `fa_realisasi_lalu`, `fa_realisasi_ini`, `fa_period_label`, `latest_revision_number = null`).
- `FaImportManager`: tambah properti terhitung `includedTotals` yang menjumlahkan `$this->rows` dengan `is_included` truthy (pagu/realisasi/sisa/persentase).
- `fa-import-manager.blade.php`: di bagian pratinjau, tampilkan strip ringkasan **Jumlah baris Pakai** (Pagu, Realisasi, Sisa, Persentase) dengan label bahwa angka ini dipakai card dashboard. Input Total tersimpan tetap seperti sekarang.
- Test:
  - Card memakai jumlah baris aktif, bukan total tersimpan (fixture dengan total tersimpan berbeda dari jumlah baris).
  - Baris dengan `is_included = false` tidak ikut dijumlah.
  - Persentase dihitung dari jumlah realisasi/pagu.
  - Fallback ke total tersimpan bila tidak ada baris aktif.
  - Ringkasan pratinjau menampilkan jumlah baris Pakai dan berubah saat checkbox diuncheck.
  - Test KPI/dashboard yang ada disesuaikan dengan angka penjumlahan baris fixture.

## Yang tersisa untuk implementasi

- Terapkan perubahan di `FaSummaryService`, `FaImportManager`, view pratinjau, dan test; jalankan suite penuh, Pint, build, lalu verifikasi browser pada data snapshot sungguhan sebelum integrasi/deploy.
