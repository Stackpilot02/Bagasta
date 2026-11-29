# Rancangan Integrasi Data SIMPEG melalui Kapow

## Tujuan

Melengkapi menu Kepegawaian BAGASTA dengan data SIMPEG, termasuk informasi yang diperlukan untuk memantau jadwal kenaikan pangkat, KGB, pensiun, dan masa berlaku dokumen. Pengambilan data dilakukan oleh Kapow, tanpa unggah file manual oleh admin.

## Cakupan dan batasan

- Kapow mengirim batch data melalui HTTPS ke API khusus BAGASTA.
- BAGASTA memvalidasi setiap data dan mencocokkan pegawai berdasarkan NIP.
- Data yang valid langsung memperbarui data pegawai terkait.
- Data yang gagal validasi tidak diterapkan; hasil dan alasannya tersedia bagi admin untuk diperiksa.
- Setiap proses impor mencatat waktu, ringkasan jumlah berhasil/gagal, dan sumber proses. Hindari menyimpan rahasia atau data sensitif yang tidak diperlukan pada log.
- Kiriman tidak otomatis menghapus atau menonaktifkan pegawai yang tidak muncul. Perubahan status pegawai memerlukan aturan eksplisit dan pemeriksaan tersendiri.
- Kredensial integrasi disimpan di environment/config rahasia, bukan di kode. Endpoint tidak memberi Kapow akses langsung ke database.
- Daftar field SIMPEG, format payload, serta pemetaan ke model BAGASTA ditetapkan setelah kemampuan Kapow dan data yang diizinkan diverifikasi.

## Pendekatan yang dipertimbangkan

1. **Impor file CSV/Excel oleh admin** — paling sederhana untuk uji awal, tetapi membutuhkan unggah manual setiap kali.
2. **Kapow mengirim data ke API BAGASTA (dipilih)** — mengurangi pekerjaan manual; memerlukan endpoint terautentikasi, validasi, dan pencatatan hasil.
3. **Kapow menulis langsung ke database** — ditolak karena melewati validasi aplikasi, mengikat kedua sistem pada skema database, dan memperbesar risiko akses serta kerusakan data.

## Keputusan desain

Gunakan pendekatan API push dari Kapow. API menerima batch terstruktur, mengolah data valid secara otomatis, dan menahan baris bermasalah untuk kontrol admin. Rancangan tidak mengasumsikan bahwa seluruh snapshot dapat menggantikan data BAGASTA secara massal. Mekanisme retry harus aman agar pengiriman batch yang sama tidak membuat duplikasi.

## Hal yang perlu dipastikan saat perencanaan

- Kapow dapat mengirim HTTP POST/JSON dan mendukung HTTPS.
- Mekanisme autentikasi yang dapat dikonfigurasi pada Kapow dan cara rotasi kredensial.
- Field SIMPEG yang boleh diambil dan tujuan penggunaannya.
- Batas ukuran batch, jadwal pengiriman, serta perilaku retry.
- Bentuk antarmuka admin untuk melihat dan menindaklanjuti baris gagal.

## Adendum Keputusan (20 November 2026)

- Kapow belum memiliki dokumentasi/contoh yang tersedia bagi tim. Atas persetujuan pengguna, pendekatan pengambilan data diubah menjadi otomasi browser dengan Playwright.
- Playwright dijalankan sebagai proses terpisah dari Laravel, membaca UI SIMPEG yang diizinkan, menormalisasi field allowlist, lalu mengirim batch ke API BAGASTA melalui HTTPS.
- Rancangan API, validasi NIP, penerapan otomatis data valid, penahanan data bermasalah untuk admin, pencatatan audit, idempotensi, dan larangan menghapus pegawai yang tidak muncul dalam batch tetap berlaku.
- URL, urutan login, field yang diizinkan, serta bentuk record harus diketahui sebelum selector dan pemetaan implementasi dibuat. Kredensial diberikan pada environment/secret store runtime, bukan melalui chat atau source control.
- Allowlist awal yang telah disetujui: NIP, nama, status kepegawaian, unit/tim, jabatan, pangkat/golongan, TMT pangkat, tanggal KGB berikutnya, dan perkiraan pensiun. NIK, alamat, rekening, serta data sensitif lain yang tidak diperlukan tidak diambil.
