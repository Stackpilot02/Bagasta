# BAGASTA — Database Schema Blueprint

Target utama: PostgreSQL. Struktur tetap dapat diadaptasi ke MySQL.

> Catatan: tipe `bigserial` dapat diterjemahkan ke `BIGINT AUTO_INCREMENT` pada MySQL.

---

## 1. Identity & Access

### users
- id BIGINT PK
- employee_id BIGINT NULL FK -> employees.id
- username VARCHAR(100) UNIQUE
- email VARCHAR(255) NULL
- password VARCHAR(255)
- is_active BOOLEAN DEFAULT TRUE
- last_login_at TIMESTAMP NULL
- created_at TIMESTAMP
- updated_at TIMESTAMP

### roles
- id BIGINT PK
- name VARCHAR(100) UNIQUE
- guard_name VARCHAR(50)

### permissions
- id BIGINT PK
- name VARCHAR(150) UNIQUE
- guard_name VARCHAR(50)

### model_has_roles
Spatie-compatible pivot.

### model_has_permissions
Spatie-compatible pivot.

### role_has_permissions
Spatie-compatible pivot.

---

## 2. Organization Master

### teams
- id BIGINT PK
- code VARCHAR(50) UNIQUE
- name VARCHAR(150)
- description TEXT NULL
- is_active BOOLEAN DEFAULT TRUE
- created_at
- updated_at

### positions
- id BIGINT PK
- code VARCHAR(50) NULL UNIQUE
- name VARCHAR(150)
- is_active BOOLEAN DEFAULT TRUE

### ranks
- id BIGINT PK
- code VARCHAR(50) NULL
- name VARCHAR(100)

### grades
- id BIGINT PK
- code VARCHAR(20) UNIQUE
- name VARCHAR(100) NULL

### employees
- id BIGINT PK
- nip VARCHAR(30) UNIQUE
- old_nip VARCHAR(30) NULL
- name VARCHAR(200)
- team_id BIGINT NULL FK -> teams.id
- position_id BIGINT NULL FK -> positions.id
- rank_id BIGINT NULL FK -> ranks.id
- grade_id BIGINT NULL FK -> grades.id
- email VARCHAR(255) NULL
- phone VARCHAR(50) NULL
- birth_date DATE NULL
- cpns_start_date DATE NULL
- pns_start_date DATE NULL
- rank_start_date DATE NULL
- next_salary_review_date DATE NULL
- retirement_date DATE NULL
- employment_status VARCHAR(50)
- is_active BOOLEAN DEFAULT TRUE
- created_at
- updated_at

Indexes:
- nip unique
- team_id
- position_id

---

## 3. Employee Documents

### employee_documents
- id BIGINT PK
- employee_id BIGINT FK -> employees.id
- document_type VARCHAR(100)
- document_number VARCHAR(100) NULL
- document_date DATE NULL
- valid_until DATE NULL
- file_id BIGINT FK -> files.id
- notes TEXT NULL
- created_at
- updated_at

---

## 4. Performance — Master

### strategic_targets
- id BIGINT PK
- year SMALLINT
- code VARCHAR(50)
- name TEXT
- is_active BOOLEAN DEFAULT TRUE
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Unique:
- `(year, code)`

### performance_indicators
- id BIGINT PK
- strategic_target_id BIGINT FK -> strategic_targets.id
- year SMALLINT
- code VARCHAR(50)
- name TEXT
- is_active BOOLEAN DEFAULT TRUE
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Unique:
- `(year, strategic_target_id, code)`

> `strategic_targets.code` adalah No/Kode yang dipilih user. Sasaran strategis mengikuti kode tersebut. IKU hanya dapat berasal dari `performance_indicators` dengan `strategic_target_id` yang sesuai.

---

## 5. Performance — Quarterly Worksheet

### performance_periods
- id BIGINT PK
- year SMALLINT
- quarter SMALLINT CHECK quarter BETWEEN 1 AND 4
- team_leader_id BIGINT FK -> employees.id
- team_id BIGINT NULL FK -> teams.id
- created_at
- updated_at

Unique:
- `(year, quarter, team_leader_id)`

### performance_entries
- id BIGINT PK
- performance_period_id BIGINT FK -> performance_periods.id ON DELETE CASCADE
- strategic_target_id BIGINT FK -> strategic_targets.id
- performance_indicator_id BIGINT FK -> performance_indicators.id
- activity_text TEXT
- obstacle_text TEXT NULL
- solution_text TEXT NULL
- follow_up_plan TEXT NULL
- follow_up_deadline DATE NULL
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Indexes:
- performance_period_id
- strategic_target_id
- performance_indicator_id
- follow_up_deadline

Business validation:
- `performance_indicator_id.strategic_target_id` MUST equal `performance_entries.strategic_target_id`.

### performance_entry_pics
- performance_entry_id BIGINT FK -> performance_entries.id ON DELETE CASCADE
- employee_id BIGINT FK -> employees.id
- created_at TIMESTAMP

Primary/Unique:
- `(performance_entry_id, employee_id)`

### performance_evidences
- id BIGINT PK
- performance_entry_id BIGINT FK -> performance_entries.id ON DELETE CASCADE
- file_id BIGINT FK -> files.id
- title VARCHAR(255) NULL
- description TEXT NULL
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

---

## 5a. Performance — Worksheet per Rincian Output (RO)

Struktur baru dipakai untuk pengisian mulai Triwulan IV 2026. Tabel lama di atas tetap dipertahankan dan dapat dibaca/diekspor melalui jalur kompatibilitas.

### performance_outputs (master RO)
- id BIGINT PK
- performance_indicator_id BIGINT FK -> performance_indicators.id ON DELETE CASCADE
- code VARCHAR(50)
- name TEXT
- description TEXT NULL
- sort_order INTEGER DEFAULT 0
- is_active BOOLEAN DEFAULT TRUE
- created_at
- updated_at

Unique:
- `(performance_indicator_id, code)`

Indexes:
- `(performance_indicator_id, sort_order)`

### performance_period_outputs (unit RO per periode)
- id BIGINT PK
- performance_period_id BIGINT FK -> performance_periods.id ON DELETE CASCADE
- performance_output_id BIGINT FK -> performance_outputs.id ON DELETE CASCADE
- pic_id BIGINT NULL FK -> employees.id ON DELETE SET NULL
- follow_up_deadline DATE NULL
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Unique:
- `(performance_period_id, performance_output_id)`

Indexes:
- `(performance_period_id, sort_order)`

Business validation:
- Tepat satu PIC aktif per unit RO-periode.
- Satu tanggal batas waktu rencana tindak lanjut per unit RO-periode.
- `performance_outputs.performance_indicator_id` harus berada pada tahun yang sama dengan periode.

### performance_output_entries (baris isian)
- id BIGINT PK
- performance_period_output_id BIGINT FK -> performance_period_outputs.id ON DELETE CASCADE
- type VARCHAR(40)
- content TEXT
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Indexes:
- `(performance_period_output_id, type, sort_order)`

Nilai `type` yang diizinkan:
- `activity`
- `obstacle`
- `solution`
- `follow_up`
- `previous_quarter_follow_up`

> Rencana tindak lanjut triwulan sebelumnya diisi manual; tidak ada penyalinan otomatis dari periode sebelumnya.

### performance_output_entry_evidences (bukti per baris)
- id BIGINT PK
- performance_output_entry_id BIGINT FK -> performance_output_entries.id ON DELETE CASCADE
- file_id BIGINT NULL FK -> files.id ON DELETE SET NULL
- external_url TEXT NULL
- title VARCHAR(255) NULL
- description TEXT NULL
- sort_order INTEGER DEFAULT 0
- created_at
- updated_at

Indexes:
- `(performance_output_entry_id, sort_order)`

> Bukti boleh berupa file lokal atau tautan eksternal. Ekspor tetap berjalan saat file lokal hilang atau `file_id` kosong.

---

## 6. Finance — Budget Transparency

### budget_years
- id BIGINT PK
- year SMALLINT UNIQUE
- initial_ceiling NUMERIC(18,2) DEFAULT 0
- notes TEXT NULL
- created_at
- updated_at

### budget_programs
- id BIGINT PK
- year SMALLINT
- code VARCHAR(50)
- name TEXT
- is_active BOOLEAN DEFAULT TRUE

Unique:
- `(year, code)`

### budget_activities
- id BIGINT PK
- budget_program_id BIGINT FK -> budget_programs.id
- code VARCHAR(50)
- name TEXT
- is_active BOOLEAN DEFAULT TRUE

### budget_accounts
- id BIGINT PK
- code VARCHAR(50)
- name TEXT
- is_active BOOLEAN DEFAULT TRUE

### budget_allocations
- id BIGINT PK
- budget_year_id BIGINT FK -> budget_years.id
- budget_activity_id BIGINT FK -> budget_activities.id
- budget_account_id BIGINT NULL FK -> budget_accounts.id
- amount NUMERIC(18,2)
- effective_date DATE
- source_revision_id BIGINT NULL
- notes TEXT NULL
- created_at
- updated_at

### budget_revisions
- id BIGINT PK
- budget_year_id BIGINT FK -> budget_years.id
- revision_number INTEGER
- revision_date DATE
- title VARCHAR(255)
- description TEXT NULL
- amount_before NUMERIC(18,2)
- amount_change NUMERIC(18,2)
- amount_after NUMERIC(18,2)
- document_file_id BIGINT NULL FK -> files.id
- created_by BIGINT FK -> users.id
- created_at
- updated_at

Unique:
- `(budget_year_id, revision_number)`

### budget_realizations
- id BIGINT PK
- budget_year_id BIGINT FK -> budget_years.id
- budget_activity_id BIGINT FK -> budget_activities.id
- budget_account_id BIGINT NULL FK -> budget_accounts.id
- realization_date DATE
- amount NUMERIC(18,2)
- source VARCHAR(100) NULL
- notes TEXT NULL
- created_by BIGINT FK -> users.id
- created_at
- updated_at

Indexes:
- realization_date
- budget_activity_id
- budget_account_id

---

## 7. Activities / Events Master

### activities
- id BIGINT PK
- code VARCHAR(50) UNIQUE
- name VARCHAR(255)
- description TEXT NULL
- start_date DATE NULL
- end_date DATE NULL
- location VARCHAR(255) NULL
- responsible_employee_id BIGINT NULL FK -> employees.id
- team_id BIGINT NULL FK -> teams.id
- created_at
- updated_at

Dipakai bersama oleh dokumentasi, agenda, generator, surat, dan arsip.

---

## 8. BMN

### assets
- id BIGINT PK
- asset_code VARCHAR(100)
- nup VARCHAR(50)
- name VARCHAR(255)
- brand VARCHAR(100) NULL
- type_model VARCHAR(150) NULL
- acquisition_year SMALLINT NULL
- acquisition_value NUMERIC(18,2) NULL
- room_id BIGINT NULL FK -> rooms.id
- responsible_employee_id BIGINT NULL FK -> employees.id
- condition VARCHAR(30)
- notes TEXT NULL
- created_at
- updated_at

Unique suggestion:
- `(asset_code, nup)`

### asset_histories
- id BIGINT PK
- asset_id BIGINT FK -> assets.id
- event_type VARCHAR(50)
- from_room_id BIGINT NULL
- to_room_id BIGINT NULL
- from_employee_id BIGINT NULL
- to_employee_id BIGINT NULL
- condition_before VARCHAR(30) NULL
- condition_after VARCHAR(30) NULL
- notes TEXT NULL
- event_date DATE
- created_by BIGINT FK -> users.id
- created_at

---

## 9. Supplies & Household

### supply_items
- id BIGINT PK
- code VARCHAR(50) UNIQUE
- name VARCHAR(200)
- unit VARCHAR(50)
- minimum_stock NUMERIC(12,2) DEFAULT 0
- is_active BOOLEAN DEFAULT TRUE

### supply_movements
- id BIGINT PK
- supply_item_id BIGINT FK -> supply_items.id
- movement_type VARCHAR(20) // IN / OUT / ADJUSTMENT
- quantity NUMERIC(12,2)
- movement_date DATE
- employee_id BIGINT NULL FK -> employees.id
- reference VARCHAR(100) NULL
- notes TEXT NULL
- created_by BIGINT FK -> users.id
- created_at

### rooms
- id BIGINT PK
- code VARCHAR(50) UNIQUE
- name VARCHAR(150)
- floor VARCHAR(50) NULL
- is_active BOOLEAN DEFAULT TRUE

### vehicles
- id BIGINT PK
- asset_id BIGINT NULL FK -> assets.id
- plate_number VARCHAR(30) UNIQUE
- name VARCHAR(150)
- is_active BOOLEAN DEFAULT TRUE

---

## 10. Planning & Legal

### legal_documents
- id BIGINT PK
- category VARCHAR(50) // SOP, SK, SE, MOU, etc
- number VARCHAR(100) NULL
- title VARCHAR(255)
- issued_date DATE NULL
- effective_date DATE NULL
- version VARCHAR(30) NULL
- is_active BOOLEAN DEFAULT TRUE
- file_id BIGINT FK -> files.id
- notes TEXT NULL
- created_at
- updated_at

---

## 11. Correspondence

### incoming_letters
- id BIGINT PK
- letter_number VARCHAR(150)
- letter_date DATE
- received_date DATE
- sender VARCHAR(255)
- subject TEXT
- file_id BIGINT NULL FK -> files.id
- created_at
- updated_at

### outgoing_letters
- id BIGINT PK
- letter_number VARCHAR(150) UNIQUE
- letter_date DATE
- recipient VARCHAR(255)
- subject TEXT
- file_id BIGINT NULL FK -> files.id
- created_at
- updated_at

### dispositions
- id BIGINT PK
- incoming_letter_id BIGINT FK -> incoming_letters.id
- from_employee_id BIGINT FK -> employees.id
- to_employee_id BIGINT FK -> employees.id
- instruction TEXT
- disposition_date DATE
- follow_up_notes TEXT NULL
- created_at
- updated_at

---

## 12. Archive

### archive_categories
- id BIGINT PK
- code VARCHAR(50) UNIQUE
- name VARCHAR(150)
- parent_id BIGINT NULL FK -> archive_categories.id

### archives
- id BIGINT PK
- archive_category_id BIGINT FK -> archive_categories.id
- title VARCHAR(255)
- document_number VARCHAR(150) NULL
- document_date DATE NULL
- description TEXT NULL
- file_id BIGINT FK -> files.id
- created_by BIGINT FK -> users.id
- created_at
- updated_at

### archive_tags
- id BIGINT PK
- name VARCHAR(100) UNIQUE

### archive_tag_map
- archive_id BIGINT FK -> archives.id
- archive_tag_id BIGINT FK -> archive_tags.id
- UNIQUE(archive_id, archive_tag_id)

---

## 13. Documentation

### activity_documentations
- id BIGINT PK
- activity_id BIGINT FK -> activities.id
- title VARCHAR(255)
- description TEXT NULL
- created_by BIGINT FK -> users.id
- created_at
- updated_at

### activity_media
- id BIGINT PK
- activity_documentation_id BIGINT FK -> activity_documentations.id
- file_id BIGINT FK -> files.id
- media_type VARCHAR(30)
- caption TEXT NULL
- captured_at TIMESTAMP NULL
- sort_order INTEGER DEFAULT 0

---

## 14. Agenda

### agenda_events
- id BIGINT PK
- activity_id BIGINT NULL FK -> activities.id
- title VARCHAR(255)
- description TEXT NULL
- starts_at TIMESTAMP
- ends_at TIMESTAMP NULL
- location VARCHAR(255) NULL
- category VARCHAR(50)
- created_by BIGINT FK -> users.id
- created_at
- updated_at

---

## 15. Announcements

### announcements
- id BIGINT PK
- title VARCHAR(255)
- body TEXT
- priority VARCHAR(20)
- publish_at TIMESTAMP
- expires_at TIMESTAMP NULL
- created_by BIGINT FK -> users.id
- created_at
- updated_at

### announcement_targets
- id BIGINT PK
- announcement_id BIGINT FK -> announcements.id
- target_type VARCHAR(30) // ALL, TEAM, USER
- team_id BIGINT NULL
- user_id BIGINT NULL

---

## 16. Helpdesk

### helpdesk_categories
- id BIGINT PK
- name VARCHAR(100)
- responsible_team_id BIGINT NULL FK -> teams.id
- is_active BOOLEAN DEFAULT TRUE

### helpdesk_tickets
- id BIGINT PK
- ticket_number VARCHAR(50) UNIQUE
- category_id BIGINT FK -> helpdesk_categories.id
- requester_id BIGINT FK -> employees.id
- assigned_to_id BIGINT NULL FK -> employees.id
- title VARCHAR(255)
- description TEXT
- status VARCHAR(30)
- created_at
- updated_at
- resolved_at TIMESTAMP NULL

> Status masih relevan untuk helpdesk; larangan status hanya berlaku pada modul Kinerja Pegawai.

---

## 17. Shared File Metadata

### files
- id BIGINT PK
- uuid UUID UNIQUE
- original_name VARCHAR(255)
- storage_disk VARCHAR(50)
- storage_path TEXT
- mime_type VARCHAR(150)
- extension VARCHAR(20) NULL
- size_bytes BIGINT
- checksum VARCHAR(128) NULL
- uploaded_by BIGINT FK -> users.id
- created_at
- updated_at

---

## 18. Generated Documents

### document_templates
- id BIGINT PK
- code VARCHAR(100) UNIQUE
- name VARCHAR(200)
- document_type VARCHAR(50)
- template_file_id BIGINT FK -> files.id
- version VARCHAR(30)
- is_active BOOLEAN DEFAULT TRUE
- created_at
- updated_at

### generated_documents
- id BIGINT PK
- document_template_id BIGINT FK -> document_templates.id
- generated_by BIGINT FK -> users.id
- related_type VARCHAR(100) NULL
- related_id BIGINT NULL
- output_file_id BIGINT FK -> files.id
- generated_at TIMESTAMP

---

## 19. Audit

### audit_logs
- id BIGINT PK
- user_id BIGINT NULL FK -> users.id
- action VARCHAR(100)
- auditable_type VARCHAR(150)
- auditable_id BIGINT NULL
- before_data JSONB NULL
- after_data JSONB NULL
- ip_address VARCHAR(45) NULL
- user_agent TEXT NULL
- created_at TIMESTAMP

Indexes:
- user_id
- auditable_type, auditable_id
- created_at

---

## 20. Important Relationships Summary

```text
employees
   ├── users
   ├── performance_periods
   ├── performance_entry_pics
   ├── assets
   ├── dispositions
   └── helpdesk_tickets

strategic_targets
   └── performance_indicators
           └── performance_entries
                   ├── performance_entry_pics
                   └── performance_evidences

budget_years
   ├── budget_revisions
   ├── budget_allocations
   └── budget_realizations

activities
   ├── activity_documentations
   ├── agenda_events
   ├── archives (via polymorphic/linking extension)
   └── generated_documents
```

---

## 21. Recommended Future Linking Table

Untuk relasi generic antarmodul, gunakan secara hati-hati:

### entity_links
- id BIGINT PK
- source_type VARCHAR(100)
- source_id BIGINT
- target_type VARCHAR(100)
- target_id BIGINT
- relation_type VARCHAR(50)
- created_at

Contoh:
- kegiatan ↔ surat tugas
- kegiatan ↔ arsip
- kegiatan ↔ laporan

Jangan memakai entity_links untuk relasi inti yang seharusnya foreign key eksplisit.
