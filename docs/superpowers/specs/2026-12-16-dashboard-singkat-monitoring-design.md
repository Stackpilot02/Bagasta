# Desain: Dashboard Singkat Monitoring per Item (2026-12-16)

## Intent dan mengapa

Tombol **Lihat semua** pada setiap kartu monitoring di Dashboard saat ini membuka `/monitoring?item=<slug>` yang langsung menampilkan tabel pegawai. Pengguna ingin tampilan yang lebih ringkas berupa **dashboard singkat** per item: ringkasan capaian, pegawai dengan capaian terbanyak, dan pegawai dengan capaian terendah, sementara fungsi tabel dan pengelolaan tetap tersedia di tab terpisah.

## Tujuan

- Halaman `/monitoring?item=<slug>` (tujuan **Lihat semua**) memiliki dua tab: **Ringkasan** (default) dan **Detail Pegawai**.
- Tab **Ringkasan** menampilkan:
  - Kartu KPI: **Sudah Mengumpulkan** (`done/total` + persentase), **Belum Mengumpulkan**, **Menunggu Verifikasi** (khusus item angka: jumlah usulan dan total nilai), serta **Capaian** (item angka: total JP terkumpul + rata-rata per pegawai; item dokumen: total dokumen + rata-rata per pegawai).
  - Progress bar capaian keseluruhan (`percentage`).
  - **Pegawai dengan Capaian Terbanyak (Top 5)** dan **Pegawai dengan Capaian Terendah (Bottom 5)** berdasarkan nilai capaian periode terpilih; tiap baris menampilkan nama, tim, nilai (mis. `52 JP` atau `2 dokumen`), status, dan bar kecil terhadap target. Ranking memakai seluruh pegawai aktif (tidak terpengaruh filter tim/cari milik tab Detail).
  - Untuk item dokumen, ranking otomatis memakai jumlah dokumen sehingga berlaku untuk semua kartu monitoring.
- Tab **Detail Pegawai** memuat seluruh tampilan lama: filter tim/cari, tabel pegawai (Pegawai, Tim, Status, aksi), tabel usulan menunggu verifikasi, Tambah entri, Koreksi, dan Kelola Item.
- Filter tahun/bulan dan tab item tetap terlihat di kedua tab.

## Non-goal / anti-goal

- Tidak membuat route/halaman baru; tetap `/monitoring?item=<slug>`.
- Tidak menambah grafik/library baru; visual memakai kartu dan bar CSS/Tailwind.
- Tidak mengubah logika perhitungan, verifikasi, koreksi, tambah entri, atau pengelolaan item.
- Tidak mengubah kartu monitoring di Dashboard.

## Kendala

- Data ranking, KPI, dan progress bar sudah tersedia dari `MonitoringProgressService::rows()`/`summary()`; dashboard memakai data tanpa filter tim/cari, sedangkan tab Detail memakai filter yang ada.
- Beberapa test lama menguji tabel/aksi di `MonitoringIndex`; test tersebut perlu berpindah ke tab Detail (`showDetail`) atau menambahkan langkah switch tab.
- Tab default Ringkasan berarti halaman hasil **Lihat semua** langsung menampilkan dashboard.

## Pendekatan yang dipertimbangkan

1. **Dua tab di halaman `/monitoring` (dipilih):** Ringkasan (dashboard singkat) + Detail Pegawai (tabel lama); paling sedikit perubahan, URL tetap, fungsi pengelolaan utuh.
2. **Halaman dashboard terpisah:** menambah route/komponen baru dan tombol tambahan; berlebihan untuk kebutuhan singkat.
3. **Dashboard di atas tabel dalam satu halaman:** halaman menjadi panjang dan tabel tetap langsung terlihat; tidak sesuai permintaan "dashboard singkat".

## Desain implementasi

- `MonitoringIndex`:
  - Tambah properti `public string $viewMode = 'summary';` dengan method `showSummary()` / `showDetail()`.
  - Properti terhitung `dashboardData` (atau data di render): ambil `rows` tanpa filter tim/cari lewat `MonitoringProgressService::rows($item, $year, $monthForItem())`; hitung `done`, `remaining`, `percentage`, total nilai, rata-rata, total pending (nilai + jumlah usulan), `topEmployees` (5 teratas, urut nilai desc lalu nama), `bottomEmployees` (5 terbawah, urut nilai asc lalu nama).
  - Label nilai adaptif: item angka memakai `unit_label` (mis. `JP`), item dokumen memakai `dokumen`.
- View `monitoring-index.blade.php`:
  - Tambah tab switch **Ringkasan** / **Detail Pegawai** di bawah tab item.
  - Blok Ringkasan: grid KPI, progress bar, dua kartu Top 5 & Bottom 5 dengan progress bar kecil; empty state bila belum ada pegawai.
  - Bungkus tabel usulan pending, filter, dan tabel pegawai dalam kondisi `@if($viewMode === 'detail')`; modal dan tombol Kelola Item tetap tersedia.
- Test:
  - Item angka: tab default Ringkasan menampilkan KPI, total/rata-rata JP, Top 5 terurut dan Bottom 5 memuat pegawai 0 JP; tabel/aksi tidak tampil sampai pindah tab Detail.
  - Item dokumen: Ringkasan memakai satuan dokumen dan ranking jumlah dokumen.
  - `showDetail` menampilkan filter, tabel, dan aksi lama; test lama disesuaikan ke tab Detail.
  - Halaman `/monitoring?item=<slug>` default ke Ringkasan (dan item sesuai slug).
- PRD ditambah catatan aditif (9.24).

## Yang tersisa untuk implementasi

- Ubah komponen/view, sesuaikan/tambah test, jalankan suite penuh + Pint + build, review independen, lalu integrasi/deploy.
