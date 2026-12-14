# Desain Ringkas — Komposisi Dashboard Eksekutif Bento (Desember 2026)

## Intent

Dashboard Eksekutif saat ini terasa "teracak": kartu monitoring 3 + 1 menggantung,
kolom kiri jauh lebih tinggi dari kanan sehingga menyisakan ruang kosong besar, KPI
berdesakan, dan Pagu & Realisasi terdampar sendiri di bagian bawah. Tujuannya
menata ulang **komposisi** agar terbaca sebagai dashboard pimpinan yang rapi dan
profesional, tanpa mengubah data atau fitur.

## Goals

- Ritme visual berbaris: ringkasan → status → operasional → pintasan.
- Tidak ada kartu menggantung atau kolom kosong pada lebar desktop umum.
- Kartu monitoring yang sudah disukai pengguna dipertahankan, hanya grid dan
  tingginya dirapikan.
- Pagu & Realisasi pindah ke baris hero, sesuai catatan PRD 5.1.

## Non-goals

- Tidak ada grafik, data, atau fitur baru; tidak ada library/dependency baru.
- Tidak mengubah halaman modul lain atau komponen monitoring di halaman `/monitoring`.
- Tidak mengubah palet BPS atau identitas tri-color.

## Pendekatan

**A. Bento berbaris (dipilih).** Menyusun ulang markup dashboard menjadi lima baris
grid yang setara. Menyelesaikan akar masalah komposisi.

**B. Dua kolom seimbang (ditolak).** Mempertahankan struktur dua kolom dan hanya
menambal tinggi kartu. Diff lebih kecil, tetapi ruang kosong tetap muncul pada
lebar layar tertentu.

## Susunan yang Disetujui

1. **Hero** — dua zona: kiri sapaan + nama + subjudul; kanan tanggal dan ringkasan
   Pagu/Realisasi ringkas (pagu, realisasi, persentase, bar tipis, tautan Detail
   bila berizin). Blok anggaran disembunyikan bila data tidak tersedia.
2. **KPI** — 5 kartu; grid `grid-cols-2 sm:grid-cols-3 xl:grid-cols-5`; kartu
   terakhir `col-span-2 sm:col-span-1` agar tidak menggantung saat 2 kolom.
3. **Monitoring Kepatuhan** — komponen kartu yang ada dipertahankan; grid
   `auto-fit minmax(260px, 1fr)`, kartu `h-full` flex, daftar nama dibatasi 2 baris,
   tombol aksi selalu rata bawah.
4. **Baris panel** — `lg:grid-cols-3`: Komposisi Pegawai, Agenda Hari Ini,
   Pengumuman Terbaru; tiap panel `h-full` dan isi kosong memakai placeholder ringkas.
5. **Akses Cepat 7 Modul** — full width; tile
   `grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7`.
6. **Hapus** section Pagu & Realisasi di bagian bawah (isi sudah pindah ke hero).

## Constraints

- Tailwind 4 dan komponen Blade yang sudah ada; tanpa JS/library baru.
- Komentar kode Bahasa Indonesia; aksesibilitas (focus ring, aria-label) dipertahankan.
- Kelas warna yang diassert `DashboardExecutiveTest` (`bps-tricolor-bar`,
  `bg-bps-blue-600`, `bg-bps-green-600`, `bg-bps-orange-500`) tetap ada.

## Verifikasi

- `php artisan test --filter="DashboardExecutiveTest|MonitoringDashboardTest"`.
- `npm run build` sukses; cek visual di lebar 1280px dan 768px.
- Suite penuh sebelum push `main`.
