# BAGASTA — Architecture

## 1. Architectural Style

BAGASTA menggunakan **modular monolith**.

Alasan:
- satu kantor/satu organisasi;
- deployment dan maintenance sederhana;
- transaksi lintas modul mudah;
- shared master data kuat;
- tidak membutuhkan kompleksitas microservices.

Modul dipisahkan secara logis agar dapat dikembangkan independen tanpa memecah deployment.

---

## 2. Recommended Stack

### Backend
- Laravel 12+
- PHP 8.3+

### Frontend
- Blade
- Livewire
- Tailwind CSS
- Alpine.js secukupnya

### Admin/Internal CRUD
- Filament

### Database
- PostgreSQL 16+ direkomendasikan
- MySQL 8+ tetap kompatibel jika dibutuhkan

### Storage
- Local/S3-compatible object storage
- Abstraction melalui Laravel Filesystem

### Documents
- PHPWord untuk DOCX
- Dompdf/Snappy hanya bila PDF diperlukan
- ZipArchive untuk paket bukti dukung

### Queue
- Laravel Queue
- database/Redis driver

### Cache
- Redis opsional

---

## 3. High-Level Architecture

```text
Browser / Mobile Browser
          │
          ▼
      Web Server
   Nginx / Apache
          │
          ▼
       Laravel
 ┌─────────────────────┐
 │ Auth & RBAC         │
 │ Dashboard           │
 │ Kepegawaian         │
 │ Keuangan            │
 │ Kinerja             │
 │ BMN                 │
 │ Perlengkapan        │
 │ Perencanaan & Hukum │
 │ Persuratan          │
 │ Arsip               │
 │ Dokumentasi         │
 │ Generator           │
 │ Agenda              │
 │ Helpdesk            │
 │ Audit               │
 └─────────────────────┘
      │       │
      │       ├──────────────► File Storage
      │
      ├──────────────────────► PostgreSQL
      │
      └──────────────────────► Queue Worker
```

---

## 4. Module Boundaries

Direktori konseptual:

```text
app/
  Domain/
    Identity/
    Employee/
    Finance/
    Performance/
    Asset/
    Supply/
    PlanningLegal/
    Correspondence/
    Archive/
    Documentation/
    DocumentGenerator/
    Agenda/
    Announcement/
    Helpdesk/
    Audit/
```

Setiap domain memiliki:
- Models
- Actions/Services
- Policies
- Queries
- DTOs bila diperlukan
- Events
- Jobs

Jangan membuat seluruh business logic di Controller/Livewire Component.

---

## 5. Authentication & Authorization

- Login menggunakan username/NIP + password.
- Laravel authentication.
- Permission berbasis role.
- Policy per resource.
- Super Admin tetap melewati permission layer yang terdokumentasi.

Direkomendasikan menggunakan `spatie/laravel-permission`.

---

## 6. Data Ownership

### Master Data Shared
- employees
- teams
- positions
- ranks
- grades
- activities
- years

Semua modul mereferensikan ID master, bukan menyimpan ulang nama sebagai data utama.

Snapshot text hanya boleh digunakan pada dokumen historis yang harus mempertahankan keadaan saat dokumen dibuat.

---

## 7. Performance Module Architecture

```text
Performance Period
       │
       ├── Team Leader
       │
       └── Performance Entries
                │
                ├── Strategic Target
                │       └── IKU
                │
                ├── PICs (many-to-many Employees)
                └── Evidences (many)
```

Alur baru per Rincian Output (RO):

```text
Strategic Target
       │
       └── IKU
             │
             └── RO (master, Performance Output)
                    │
                    └── RO-periode (Performance Period Output)
                             ├── PIC tunggal (Employee)
                             ├── Batas waktu tindak lanjut
                             └── Baris isian (performance_output_entries)
                                      ├── activity
                                      ├── obstacle
                                      ├── solution
                                      ├── follow_up
                                      ├── previous_quarter_follow_up
                                      └── Bukti dukung
```

Dependent dropdown:

```text
Code selected
   ↓
GET allowed strategic targets
   ↓
Strategic target selected
   ↓
GET allowed IKUs
   ↓
IKU selected
   ↓
GET active ROs of that IKU and year
```

Server tetap memvalidasi relasi walaupun UI telah memfilter opsi. Tabel dan alur `performance_entries` lama tetap tersedia untuk data historis.

---

## 8. Word Export Flow

Ekspor baru dibatasi pada satu RO-periode dan satu jenis isian:

```text
User clicks Download Word/ZIP on one RO + one type
        ↓
Load RO-periode, IKU, Sasaran, PIC, deadline
        ↓
Load matching entries only
        ↓
Render DOCX (metadata + rows + evidence)
        ↓
ZIP optional: DOCX + evidence of that RO/type only
        ↓
Return .docx or .zip
```

Nama file memuat tahun, triwulan, kode RO, dan jenis isian:

```text
Kinerja_{tahun}_TW{triwulan}_{kode-ro}_{jenis}.docx
Kinerja_{tahun}_TW{triwulan}_{kode-ro}_{jenis}.zip
```

Ekspor lama seluruh periode tetap tersedia untuk membaca `performance_entries` historis.

```text
User clicks Download Word
        ↓
Load Performance Period + Entries
        ↓
Load PIC + Evidence metadata
        ↓
Render DOCX template
        ↓
Embed supported images
        ↓
Add attachment index
        ↓
Return .docx
```

Paket lengkap:

```text
Generate DOCX
     +
Copy evidence files
     ↓
Create ZIP
     ↓
Download
```

Untuk data besar, generation dijalankan via queue dan file hasil disimpan sementara.

---

## 9. Finance Module Architecture

Finance module bersifat **transparency/read-model oriented**.

Entities:
- budget_years
- budget_programs
- budget_activities
- budget_accounts
- budget_allocations
- budget_revisions
- budget_realizations

Dashboard tidak membaca tabel transaksi satu per satu secara berat. Gunakan aggregation query/service dan caching bila volume meningkat.

---

## 10. File Management

Semua file disimpan melalui satu abstraction.

Metadata minimal:
- original_name
- stored_name/path
- mime_type
- size
- checksum
- uploaded_by
- related entity
- created_at

Aturan:
- nama file asli tidak dipakai sebagai storage key;
- random UUID/path;
- validasi MIME dan extension;
- download melalui authorization gate;
- file sensitif tidak boleh public URL langsung.

---

## 11. Audit Architecture

Gunakan event/activity log.

Audit wajib untuk:
- perubahan master pegawai;
- perubahan master kinerja;
- perubahan anggaran/revisi/realisasi;
- perubahan role/permission;
- delete data penting;
- upload/delete dokumen sensitif.

Audit entry:
- actor
- action
- entity_type
- entity_id
- before
- after
- ip_address
- user_agent
- timestamp

---

## 12. Search

Tahap awal:
- PostgreSQL full-text / ILIKE;
- search per module + global search service.

Jika data berkembang besar:
- Meilisearch opsional.

Jangan menambahkan search engine eksternal sebelum diperlukan.

---

## 13. Notifications

Channel awal:
- in-app notification.

Opsional:
- email;
- WhatsApp gateway.

Notifikasi dibuat event-driven.

---

## 14. Deployment

### Recommended
Linux Server:
- Ubuntu LTS
- Nginx
- PHP-FPM
- PostgreSQL
- Supervisor/systemd queue worker
- SSL

### Environment
- development
- staging
- production

Jangan development langsung pada production database.

---

## 15. Backup

- Database: daily automated backup.
- File storage: incremental backup.
- Minimum retention: 30 hari untuk daily backup.
- Monthly snapshot lebih panjang.
- Restore test dilakukan berkala.

---

## 16. Logging & Monitoring

- Laravel logs;
- error reporting;
- slow query monitoring;
- failed jobs dashboard;
- disk usage monitoring;
- backup status.

---

## 17. Security Controls

- CSRF protection;
- XSS escaping;
- parameterized ORM queries;
- rate-limit authentication;
- password hashing Argon2id/Bcrypt;
- session regeneration;
- authorization server-side;
- file upload validation;
- no executable uploads;
- secure headers;
- HTTPS production.

---

## 18. API Strategy

BAGASTA dibuat web-first.

API dibuat hanya jika:
- dibutuhkan mobile app;
- integrasi antar sistem;
- Google Sheet/API import;
- sinkronisasi eksternal.

API menggunakan versioning `/api/v1/...`.

---

## 19. Integration Principle

BAGASTA **tidak menggantikan sistem BPS pusat**.

Integrasi dapat berupa:
- external link;
- SSO jika kelak tersedia dan diizinkan;
- import/export;
- API resmi jika tersedia;
- scheduled sync jika memiliki kredensial dan izin.

Tidak melakukan scraping aplikasi internal BPS sebagai fondasi integrasi.

---

## Penanganan Identitas Pengguna (Aditif - Desember 2026)

- Model autentikasi kanonis project ini adalah `App\Models\User` (warisan konvensi Laravel). Model ini tidak dipindahkan ke `App\Domain\Identity` agar tetap kompatibel dengan `config/auth.php`, panel Filament, integrasi `spatie/laravel-permission`, factory, seeder, dan test yang sudah ada.
- Data induk pegawai tetap berada di domain kepegawaian melalui `App\Domain\Employee\Models\Employee`. Akun pengguna terhubung ke pegawai melalui kolom `employee_id` pada `users` dengan relasi `User::employee()` dan `Employee::user()`.
- Saat ini tidak ada folder `app/Domain/Identity`. Nama `Identity/` pada diagram batas modul di bagian 4 bersifat konseptual.
- Bila kelak domain identitas dibuat sebagai folder tersendiri, pemindahan `App\Models\User` harus direncanakan bersama perubahan `config/auth.php`, panel provider, factory, seluruh referensi model, serta test terkait agar tidak menimbulkan breaking change.
