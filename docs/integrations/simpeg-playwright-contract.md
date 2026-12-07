# Kontrak Integrasi SIMPEG–BAGASTA melalui Playwright

## Status

Kontrak canonical awal berdasarkan allowlist yang disetujui. URL SIMPEG, label halaman, dan selector Playwright akan ditambahkan setelah akses sumber resmi tersedia. Dokumen ini tidak menyimpan kredensial atau data pegawai nyata.

## Data yang boleh diproses

Satu record hanya boleh memuat field berikut:

| Field canonical | Tipe | Ketentuan |
|---|---|---|
| `nip` | string | Wajib; kunci pencocokan pegawai |
| `name` | string | Nama pegawai |
| `employment_status` | string | Status kepegawaian, bukan status aktif BAGASTA |
| `team` | string | Nama/kode unit atau tim sesuai nilai sumber |
| `position` | string | Nama/kode jabatan sesuai nilai sumber |
| `rank` | string | Nama/kode pangkat sesuai nilai sumber |
| `grade` | string | Nama/kode golongan sesuai nilai sumber |
| `rank_start_date` | tanggal/null | TMT pangkat; format `YYYY-MM-DD` |
| `next_salary_review_date` | tanggal/null | Tanggal KGB berikutnya; format `YYYY-MM-DD` |
| `retirement_date` | tanggal/null | Perkiraan tanggal pensiun; format `YYYY-MM-DD` |

NIK, alamat, rekening, password, cookie, token sesi SIMPEG, dan informasi lain di luar tabel tidak boleh diambil, dikirim, dicatat, atau disimpan pada hasil impor.

## Request dari scraper

```json
{
  "batch_id": "UUID unik untuk satu snapshot/pengiriman",
  "records": [
    {
      "nip": "199001012020011001",
      "name": "Nama Pegawai",
      "employment_status": "PNS",
      "team": "Nama Tim",
      "position": "Nama Jabatan",
      "rank": "Nama Pangkat",
      "grade": "III/a",
      "rank_start_date": "2024-04-01",
      "next_salary_review_date": "2026-04-01",
      "retirement_date": "2045-01-01"
    }
  ]
}
```

- Kirim melalui `POST /api/integrations/simpeg/imports` dengan `Content-Type: application/json`.
- Gunakan HTTPS dan header `Authorization: Bearer <token integrasi>`.
- `batch_id` yang sama digunakan kembali untuk retry dari batch yang sama.
- `records` harus berupa array. Baris tanpa NIP atau dengan tanggal tidak valid menjadi issue baris; request malformed atau tanpa batch ID ditolak.
- Batas awal jumlah record per request adalah 500; batas runtime dapat diatur melalui `SIMPEG_IMPORT_MAX_RECORDS`.
- Data master (`team`, `position`, `rank`, `grade`) dicocokkan ke master BAGASTA. Nilai yang tidak cocok atau ambigu menjadi issue; integrasi tidak membuat master baru.
- Record dicocokkan berdasarkan NIP. NIP yang belum ada menjadi issue; integrasi tidak membuat pegawai baru dan tidak membuat akun login.
- Hanya field yang hadir dan bernilai non-kosong yang diperbarui. Nilai kosong/tidak hadir tidak menghapus data BAGASTA.
- Snapshot tidak menghapus pegawai dan tidak mengubah `is_active`.

## Respons

Untuk batch yang telah diproses, API mengembalikan status berhasil dengan JSON ringkasan:

```json
{
  "import_id": 123,
  "batch_id": "UUID unik untuk satu snapshot/pengiriman",
  "status": "completed_with_issues",
  "total": 1,
  "updated": 0,
  "issues": 1
}
```

Respons tidak berisi credential, payload mentah, atau data sensitif yang tidak diperlukan. Retry atas `batch_id` yang sudah tercatat mengembalikan ringkasan run yang sama tanpa membuat duplikasi.

## Kredensial dan operasional

- Kredensial login SIMPEG dan token API hanya disediakan melalui environment/secret store pada mesin runtime.
- Jangan kirim kredensial melalui chat, simpan di `.env.example`, log, screenshot, atau source control.
- State browser Playwright tidak dipersistenkan secara default.
- Jadwal eksekusi ditentukan setelah alur login, batas akses, dan ketersediaan host runtime diverifikasi.
