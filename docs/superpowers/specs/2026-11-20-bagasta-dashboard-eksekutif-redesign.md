# Desain: Dashboard Eksekutif — Perbaikan Tampilan

Tanggal: 2026-11-20
Branch: feature/bagasta-1.0-prioritas

## Intent

Perbarui halaman Dashboard Eksekutif (root, `resources/views/portal/dashboard.blade.php`) agar tersusun sebagai dashboard eksekutif, dengan hierarki visual:

- **Hero header** — sapaan khusus pengguna (`$user->employee?->name` dengan fallback ke username), tanggal hari ini.
- **KPI strip** — 5 kartu metrik utama: Pegawai Aktif, Arsip Digital, Template Aktif, Agenda Hari Ini, Entri Kinerja.
- **Baris tengah (grid 2 kolom)** — kiri: Panel Komposisi Pegawai Aktif (bar per status PNS/PPPK/CPNS/Lainnya dengan persentase) + Panel Akses Cepat 7 Modul Prioritas; kanan: Panel Agenda Hari Ini (item hari ini dari `agenda_events`) + Panel Pengumuman Terbaru (terbit, belum expired, limit 3).
- **Panel Pagu & Realisasi** — pagu, sisa realisasi, persentase, dan bar progres (hanya saat data anggaran tersedia).

Semua data dari database (tidak ada hardcode). Tidak menambah library grafik baru.

## Goals

1. Panel Agenda Hari Ini menunjukkan agenda riil hari ini.
2. Panel Pengumuman Terbaru menunjukkan pengumuman terbit yang belum expired.
3. Panel Komposisi Pegawai menunjukkan persebaran status pegawai aktif.
4. Sapaan pengguna menggunakan nama pegawai.

## Non-goals

- Tidak menambah grafik atau library baru.
- Tidak mengubah sidebar, menu, atau portal lain.
- Tidak mengubah metrik yang sudah ada.

## Data Controller

- `agendaToday`: `AgendaEvent` hari ini (Jakarta), order asc, limit 5.
- `announcements`: `Announcement` terbit, belum expired, limit 3.
- `employeeComposition`: count pegawai aktif non-placeholder berdasarkan `employment_status`.
- `ceiling`, `realization`, `percentage`: dari `BudgetSummaryService` (tetap).

## Data Pegawai Meiyat (dan Rekomendasi Solusi)

- Baru: Agusten Henro Rumahorbo (NIP 199408092022031003).
- Diperbarui: 20 pegawai, status/gol/date mulai terbaru dari file.
- Upload: `Daftar_Pegawai_KONDISI_MEI_2026.xlsx` (konversi via Excel COM, tracked).
- Seeder: `EmployeeMei2026Seeder`, updateOrCreate by NIP, mapping kolom (NIP, Nama, Jabatan, Gol.Akhir, TMT Gol., TMT CPNS, Status, Pend.(SK)).
- Import: 21 pegawai aktif (Super Admin placeholder tetap non-aktif).

## Review Focus

- Pengguna tak punya employee → greeting fallback ke username.
- Status pegawai tidak dikenali → "Lainnya".
- `Pegawai Aktif` nip=000000000000000000 tidak masuk hitungan.

## Batasi Build (approximas)

1. Selambat mengimport pegawai meiyat.
2. Dashboard rebuild controller+view.
3. Test update (4 test).

## Batasi Final

Tidak ada perubahan schema/route. Commit: "feat: rebuild dashboard eksekutif - sapaan, agenda & pengumuman riil, komposisi pegawai".
