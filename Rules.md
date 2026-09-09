# BAGASTA — Development Rules

Dokumen ini adalah aturan tetap untuk pengembangan BAGASTA.

---

## 1. Product Rules

1. BAGASTA adalah portal internal BPS Kabupaten Padang Lawas.
2. Jangan menduplikasi fitur aplikasi resmi BPS pusat tanpa kebutuhan yang jelas.
3. Prioritaskan integrasi/shortcut bila layanan pusat telah tersedia.
4. Semua modul wajib menggunakan master data bersama jika entitasnya sama.
5. Jangan membuat data pegawai terpisah di setiap modul.
6. Jangan menambah workflow approval jika proses bisnis tidak membutuhkannya.
7. Modul Kinerja Pegawai tidak memiliki status submit/approve/final.

---

## 2. UX Rules

1. Tindakan paling sering digunakan harus dapat dicapai maksimal 2–3 klik dari dashboard.
2. Jangan menggunakan modal untuk seluruh proses panjang; gunakan page/drawer untuk form kompleks.
3. Tabel harus memiliki search/filter bila data berpotensi >50 baris.
4. Teks panjang pada tabel menggunakan truncation + detail drawer/modal.
5. Jangan menampilkan lebih dari satu primary CTA dalam satu area aksi.
6. Destructive action wajib memiliki konfirmasi.
7. Empty state harus memberi arahan aksi berikutnya.
8. Form harus mempertahankan input pengguna jika validasi gagal.

---

## 3. UI Rules

1. Dilarang menggunakan gradient dekoratif sebagai elemen utama UI.
2. Dilarang glassmorphism, neon glow, floating orb, atau dekorasi template AI generik.
3. Gunakan maksimal 1 primary accent + semantic colors.
4. Jangan menjadikan semua konten sebagai card.
5. Gunakan icon library konsisten.
6. Jangan mencampur emoji sebagai icon navigasi produksi.
7. Semua halaman mengikuti spacing scale yang konsisten.
8. Dark mode bukan prioritas BAGASTA 1.0.

---

## 4. Coding Rules

1. Gunakan Laravel conventions.
2. Business logic kompleks tidak boleh berada di controller/Livewire component.
3. Gunakan Service/Action class untuk proses bisnis.
4. Gunakan Form Request/validated properties untuk input.
5. Gunakan Policy/Gate untuk authorization.
6. Jangan mengandalkan hidden button untuk security.
7. Query kompleks diletakkan di Query Object/Service.
8. Hindari N+1 queries; gunakan eager loading.
9. Database transaction wajib untuk perubahan multi-tabel yang harus atomik.
10. Soft delete hanya untuk entitas yang memang membutuhkan recovery/audit.

---

## 5. Naming Rules

### Database
- snake_case
- plural table names
- FK: `{entity}_id`
- timestamp default: `created_at`, `updated_at`

### PHP
- Class: PascalCase
- Method/property: camelCase
- Enum: PascalCase

### Routes
- kebab-case URL
- RESTful naming bila relevan

---

## 6. Database Rules

1. Setiap tabel memiliki primary key.
2. Gunakan foreign key constraints.
3. Tambahkan index untuk FK dan kolom filter utama.
4. Data uang menggunakan decimal/integer nominal, bukan float.
5. Tanggal menggunakan date/datetime yang sesuai.
6. Jangan simpan comma-separated IDs.
7. Many-to-many selalu memakai pivot table.
8. Jangan menyimpan file binary langsung di database.
9. Gunakan unique constraint untuk kombinasi data yang memang harus unik.

---

## 7. Kinerja Pegawai Rules

1. Kode → Sasaran Strategis → IKU wajib saling terkait.
2. UI dependent dropdown bukan satu-satunya validasi; backend wajib memastikan relasi valid.
3. Satu lembar kerja triwulan dapat mempunyai banyak detail aktivitas.
4. Satu detail aktivitas dapat mempunyai banyak PIC.
5. Satu detail aktivitas dapat mempunyai banyak bukti dukung.
6. Setelah disimpan, data langsung tampil pada tabel.
7. Tidak ada status workflow.
8. Ketua Tim secara default melihat data miliknya sendiri.
9. Pimpinan/admin dengan permission dapat melihat seluruh Ketua Tim.
10. Export Word harus mencakup seluruh detail sesuai filter tahun + triwulan + ketua tim.
11. Gambar bukti dukung boleh ditanam ke Word.
12. File non-gambar tetap tercantum di daftar lampiran dan disertakan pada ZIP.

---

## 8. Finance Rules

1. Finance module ditujukan untuk transparansi internal.
2. Jangan mengklaim BAGASTA sebagai sistem resmi penganggaran/akuntansi pemerintah.
3. Semua revisi harus mempertahankan histori.
4. Jangan overwrite pagu historis tanpa catatan revisi.
5. Pagu, realisasi, dan sisa harus dapat direkonsiliasi.
6. Indikator warna realisasi bersifat informatif, bukan otomatis menilai kinerja baik/buruk.

---

## 9. File Upload Rules

1. Validasi extension + MIME type.
2. Batasi ukuran upload per kategori.
3. Gunakan nama storage random/UUID.
4. Simpan original filename di metadata.
5. File internal tidak boleh diekspos melalui public directory tanpa authorization.
6. Semua download sensitif melalui controller/action yang memeriksa permission.
7. Hapus file fisik hanya setelah transaksi database berhasil.

---

## 10. Security Rules

1. Tidak menyimpan password plaintext.
2. Tidak menulis secret/API key ke source code.
3. Gunakan `.env` untuk secret.
4. Jangan commit `.env`.
5. Production wajib HTTPS.
6. Semua endpoint mutasi memerlukan CSRF/auth sesuai konteks.
7. User input tidak pernah dipercaya langsung.
8. Log tidak boleh merekam password/token.

---

## 11. Audit Rules

Audit wajib untuk:
- role/permission;
- user management;
- master kinerja;
- data keuangan;
- deletion data penting;
- perubahan BMN;
- perubahan dokumen/arsip sensitif.

Audit tidak boleh dapat dihapus oleh admin biasa.

---

## 12. Testing Rules

Minimum:
- unit test untuk business rule penting;
- feature test untuk auth/permission;
- feature test untuk kinerja dependent relation;
- feature test untuk finance calculation;
- test export Word;
- test file upload authorization.

Setiap bug kritis yang pernah terjadi harus mendapat regression test.

---

## 13. Git Rules

Branch:
- `main` production-ready
- `develop` integration bila tim >1
- `feature/...`
- `fix/...`

Commit message singkat dan menjelaskan perubahan.

Jangan commit:
- vendor/
- node_modules/
- .env
- generated exports
- uploaded user documents

---

## 14. Definition of Ready untuk Fitur Baru

Fitur baru baru boleh dikoding jika sudah jelas:
- siapa pengguna;
- masalah yang diselesaikan;
- data input;
- output;
- permission;
- relasi dengan modul lain;
- acceptance criteria.

---

## 15. Definition of Done

Fitur dianggap selesai bila:
- business flow bekerja;
- authorization benar;
- validation benar;
- UI responsive;
- error state tersedia;
- audit ditambahkan bila perlu;
- test penting lolos;
- tidak menambah technical debt yang tidak terdokumentasi.
