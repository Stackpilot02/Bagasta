# Operasional Integrasi SIMPEG–BAGASTA

## Status saat ini

- API penerima dan pencatatan hasil impor BAGASTA sudah tersedia.
- Data valid diperbarui berdasarkan NIP; record bermasalah ditampilkan kepada Admin Kepegawaian di menu **Kepegawaian**.
- Normalizer hanya mengeluarkan allowlist canonical.
- Scraper browser belum dapat dijalankan sampai URL/halaman SIMPEG dan alur autentikasi yang diizinkan tersedia. Jangan membuat selector berdasarkan tebakan.

## Endpoint BAGASTA

- Method/path: `POST /api/integrations/simpeg/imports`
- Wajib HTTPS untuk lalu lintas non-lokal.
- Header: `Authorization: Bearer <SIMPEG_IMPORT_TOKEN>`
- Environment BAGASTA:
  - `SIMPEG_IMPORT_TOKEN`: token rahasia integrasi; atur lewat secret store/environment runtime.
  - `SIMPEG_IMPORT_MAX_RECORDS`: batas batch, default `500`.

API menerima format dan allowlist pada `simpeg-playwright-contract.md`. API menolak field lain di luar allowlist. NIP yang tidak dikenal atau nilai master yang tidak cocok tidak membuat pegawai/master baru. Field yang kosong/tidak dikirim tidak menghapus nilai lama. Pengiriman batch sama tidak diterapkan ulang.

## Kode respons

- `200`: batch diproses; periksa `status`, `updated`, dan `issues`.
- `401`: bearer token tidak ada/tidak cocok.
- `422`: envelope, batch ID, batas ukuran, atau field record tidak sesuai kontrak.
- `429`: permintaan melampaui batas rate API.
- `503`: token integrasi belum disetel pada runtime BAGASTA.

Respons dan log tidak boleh memuat token, cookie, password, payload lengkap, atau data di luar allowlist.

## Pemeriksaan admin

Admin Kepegawaian membuka menu **Kepegawaian** → bagian **Riwayat Sinkronisasi SIMPEG**. Gunakan **Periksa data** pada batch yang memiliki record bermasalah. Perbaiki sumber/master data SIMPEG/BAGASTA sesuai penyebab lalu kirim ulang dengan batch ID baru untuk snapshot yang sudah diperbaiki; retry ID lama hanya mengembalikan ringkasan hasil yang sama.

## Aktivasi scraper (menunggu sumber SIMPEG)

Sebelum membuat dan menjadwalkan `scripts/simpeg/scrape.mjs`, pemilik sistem harus menyediakan:

1. URL dasar dan persetujuan otomasi untuk akun yang digunakan.
2. Alur login nyata (termasuk SSO/MFA bila berlaku) dan halaman daftar pegawai.
3. Contoh tampilan/data yang disamarkan untuk memetakan label dan format tanggal ke field canonical.
4. Host runtime yang dapat mengakses SIMPEG dan BAGASTA melalui HTTPS.
5. Kredensial yang dipasang langsung sebagai secret/environment pada host runtime; jangan tempelkan credential, cookie, atau file state browser di repository/chat.

Record tanggal yang tersedia hari ini menampilkan TMT pangkat, tanggal KGB berikutnya, dan perkiraan pensiun. BAGASTA tidak menghitung tanggal eligible kenaikan pangkat dari TMT tanpa aturan resmi; apabila SIMPEG menyediakan tanggal eligibility tersendiri, field tersebut perlu disetujui dan ditambahkan ke allowlist sebelum pemetaan.
