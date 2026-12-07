# Rancangan Impor File Ekspor SIMPEG ke Menu Kepegawaian

## Tujuan
Menyediakan tombol unggah resmi di halaman Kepegawaian agar Admin Kabupaten (`pegawai.manage`) dapat memperbarui data pegawai BAGASTA langsung dari file hasil ekspor SIMPEG BPS (`Daftar Pegawai_*.xls` maupun `.xlsx`), sekaligus mengimpor data terbaru `Daftar Pegawai_20261129153307.xls`.

## Pendekatan yang Dipertimbangkan
1. **Tombol upload di halaman Kepegawaian + pembaca `.xls`/`.xlsx` native PHP (Dipilih):** Admin cukup unggah file ekspor resmi SIMPEG tanpa terminal dan tanpa bergantung pada instalasi Microsoft Excel/LibreOffice di server; riwayat & kendala baris langsung tampil di panel Riwayat Sinkronisasi SIMPEG.
2. **Perintah terminal saja:** Kurang praktis untuk pembaruan rutin oleh Admin Kepegawaian.
3. **Otomasi browser langsung ke SIMPEG:** Dibatalkan karena proteksi anti-bot Cloudflare pada SSO/SIMPEG.

## Cakupan dan Aturan Pemetaan
- **Akses & Validasi:** Hanya pengguna dengan permission `pegawai.manage`. Validasi ekstensi/ukuran file (`.xls`/`.xlsx`, maks 5 MB) dan kecocokan kolom header wajib (`NIP`, `Nama`, `Jabatan`, `Gol.Akhir`, `TMT Gol.`, `Status`, dll.) sebelum mengubah database.
- **Pencocokan Pegawai:** Berdasarkan `NIP` 18 digit. Pegawai yang sudah ada diperbarui; pegawai di database yang tidak muncul di file ekspor (mis. Joni Saputra Hasibuan) **tetap dipertahankan** dan tidak dinonaktifkan otomatis.
- **Field yang Diperbarui (hanya bila nilai di file tidak kosong):**
  - `name`, `old_nip` (dari `NIP BPS`), `employment_status` (`PNS`/`PPPK`/`CPNS`), `education` (`Pend.(SK)`), `birth_date` (`Tgl.Lahir`), `gender` (`LK`→`L`, `PR`→`P`), `cpns_start_date` (`TMT CPNS`), `rank_start_date` (`TMT Gol.`), serta `email` (`<Username>@bps.go.id`).
  - **Master Jabatan & Golongan:** Dicocokkan ke tabel `positions` dan `grades`; jika muncul jabatan/golongan resmi baru dari SIMPEG (mis. *Pranata Keuangan APBN Terampil Subbagian Umum* untuk Ben Boman Limbong), master dibuat otomatis konsisten dengan `EmployeeMei2026Seeder`.
  - **Master Pangkat (`ranks`):** Dipetakan otomatis dari kode golongan ASN standar (`IV/a` → *Pembina*, `III/d` → *Penata Tingkat I*, `III/c` → *Penata*, `III/b` → *Penata Muda Tingkat I*, `III/a` → *Penata Muda*, `II/d` → *Pengatur Tingkat I*, `II/c` → *Pengatur*, serta golongan PPPK `IX`/`VII`/`V`).
- **Kalkulasi Jadwal Otomatis:**
  - **Perkiraan Pensiun (`retirement_date`):** Untuk PNS/PPPK, dihitung dari `Tgl.Lahir` + BUP 58 tahun (jatuh pada tanggal 1 bulan berikutnya).
  - **KGB Berikutnya (`next_salary_review_date`):** Siklus 2 tahun ke depan berdasarkan `TMT CPNS` / `TMT Gol.`.
- **Pencatatan & Keamanan:** File sementara langsung dihapus seusai proses. Hasil run (`updated_records`, `issue_records`) tercatat di `simpeg_imports` (`source = 'simpeg_export'`). Tiga grafik statistik dan tab Folder Dokumen di halaman Kepegawaian tetap utuh.
