# BAGASTA — Design System & UI Blueprint

**Arah desain:** modern, institusional, bersih, editorial, efisien.  
**Anti-pattern:** dashboard generik penuh gradient, kartu berlebihan, icon random, glassmorphism, glow, hero besar yang membuang ruang, dan tampilan “AI slop”.

---

## 1. Design Direction

BAGASTA harus terasa seperti aplikasi kerja premium yang dibuat khusus untuk kantor, bukan template admin generik.

Karakter visual:
- tenang;
- profesional;
- whitespace cukup;
- fokus pada data;
- sedikit dekorasi;
- hierarki tipografi kuat;
- tabel nyaman dibaca;
- warna aksen digunakan selektif.

Referensi rasa visual: perpaduan Linear, Notion, Stripe Dashboard, Gov.uk modern service patterns, dan aplikasi enterprise modern; bukan meniru persis.

---

## 2. Color Palette

### Primary — Deep Teal
- `#0F4C5C` — Primary 700
- `#176B7A` — Primary 600
- `#2B8190` — Primary 500
- `#DCEDEF` — Primary 100
- `#F2F8F9` — Primary 50

Alasan: memberi identitas kuat, profesional, modern, dan tidak terlalu identik dengan palet dashboard BPS yang generik.

### Accent — Warm Amber
- `#D97706` — Accent 600
- `#F59E0B` — Accent 500
- `#FEF3C7` — Accent 100

Dipakai terbatas untuk highlight, notifikasi, atau elemen penting.

### Neutral
- `#111827` — Ink 900
- `#1F2937` — Ink 800
- `#4B5563` — Ink 600
- `#6B7280` — Ink 500
- `#9CA3AF` — Ink 400
- `#D1D5DB` — Border 300
- `#E5E7EB` — Border 200
- `#F3F4F6` — Surface 100
- `#F8FAFC` — App Background
- `#FFFFFF` — Surface

### Semantic
- Success: `#15803D`
- Warning: `#B45309`
- Danger: `#B91C1C`
- Info: `#0369A1`

Hindari penggunaan semua warna semantic sekaligus dalam satu halaman.

---

## 3. Typography

Preferensi font UI:
1. Inter
2. Geist Sans
3. system-ui fallback

Skala:
- Display: 32/40, 700
- H1: 28/36, 700
- H2: 22/30, 650
- H3: 18/26, 650
- Body: 14/22, 400
- Body Small: 13/20, 400
- Label: 12/16, 600
- Table: 13/20

Gunakan uppercase hanya untuk micro-label, bukan heading utama.

---

## 4. Layout

### Desktop
- Sidebar: 240px
- Collapsed sidebar: 72px
- Topbar: 64px
- Content max-width: 1600px
- Main page padding: 24–32px

### Mobile
- Sidebar menjadi drawer.
- Topbar tetap ringkas.
- Tabel menggunakan horizontal scroll atau adaptive card-row hanya bila benar-benar perlu.

---

## 5. Sidebar

Sidebar berwarna off-white atau dark ink lembut, bukan gradient.

Struktur:

```text
BAGASTA
Satu Portal, Semua Layanan

Dashboard

LAYANAN
Kepegawaian
Keuangan
Kinerja Pegawai
BMN
Perlengkapan & Rumah Tangga
Perencanaan & Hukum
Persuratan
Arsip
Dokumentasi

TOOLS
BAGASTA Generator
Pusat Dokumen
Agenda
Pengumuman
Helpdesk

SISTEM
Pengguna
Role & Permission
Audit Log
Pengaturan
```

Gunakan icon outline konsisten (Lucide/Heroicons). Satu ukuran icon untuk sidebar.

---

## 6. Dashboard

Jangan menggunakan 12 kartu KPI kecil sekaligus.

Komposisi ideal:

```text
┌──────────────────────────────────────────────────────────────┐
│ Selamat datang, Ahmad                     Rabu, 9 Sep 2026   │
│ Ringkasan aktivitas dan informasi kantor hari ini.           │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  PAGU & REALISASI                 AGENDA HARI INI             │
│  Rp 8,12 M                        09:00 Rapat Tim             │
│  Realisasi 71,6%                  14:00 Monitoring            │
│  ━━━━━━━━━━━━━━━━░░░░                                         │
│                                                              │
├──────────────────────────────────────────────────────────────┤
│ KINERJA TRIWULAN III                                         │
│ 7 Ketua Tim sudah mengisi • 1 belum ada isian                │
│ [Lihat Kinerja]                                               │
├──────────────────────────────────────────────────────────────┤
│ QUICK ACCESS                  PENGUMUMAN                      │
│ Lembur · Arsip · BMN          Informasi terbaru...            │
└──────────────────────────────────────────────────────────────┘
```

Gunakan “sections” dan data blocks, bukan semua elemen berbentuk card.

---

## 7. Modul Kinerja Pegawai

### Header halaman

```text
Kinerja Pegawai
Lembar Kerja Triwulanan Ketua Tim

[Tahun: 2026] [Triwulan: III] [Ketua Tim: Saya]

+ Tambah Aktivitas                          Download Word
```

### Form Tambah Aktivitas

Form dibuat 2 kolom pada desktop.

Bagian 1 — Klasifikasi
- No/Kode
- Sasaran Strategis
- IKU

Kode → Sasaran → IKU menggunakan dependent dropdown.

Bagian 2 — Pelaksanaan
- Aktivitas yang dilakukan di TW
- Kendala yang dihadapi
- Solusi yang dilakukan

Bagian 3 — Tindak Lanjut
- Rencana tindak lanjut
- PIC tindak lanjut (multi-select searchable)
- Batas waktu tindak lanjut

Bagian 4 — Bukti Dukung
- drag & drop upload;
- daftar file;
- preview gambar;
- hapus sebelum simpan.

CTA:
- Simpan Aktivitas
- Batal

Tidak ada status workflow.

---

## 8. Tabel Kinerja

Tabel merupakan pusat pengalaman modul ini.

Kolom:
- Kode
- Sasaran Strategis
- IKU
- Aktivitas
- Kendala
- Solusi
- Tindak Lanjut
- PIC
- Batas Waktu
- Bukti
- Aksi

Aturan UI:
- sticky header;
- first column tetap kecil;
- text panjang maksimal 2–3 baris lalu ellipsis;
- klik cell membuka drawer detail;
- PIC menggunakan small avatar/initial chips;
- Bukti menggunakan `3 file` + paperclip;
- Aksi menggunakan menu kebab untuk Edit/Hapus;
- jangan menaruh 4 tombol warna-warni per baris.

Filter bar:

```text
[Search...] [Tahun ▼] [Triwulan ▼] [Ketua Tim ▼] [Sasaran ▼] [IKU ▼]
```

---

## 9. Keuangan — Dashboard Transparansi

Tampilan utama:

```text
Keuangan
Transparansi Anggaran 2026

Pagu setelah revisi
Rp 8.125.000.000

Realisasi
Rp 5.820.000.000   71,63%
━━━━━━━━━━━━━━━━━━░░░░

Sisa Anggaran
Rp 2.305.000.000
```

Di bawahnya:
- chart realisasi bulanan;
- tabel riwayat revisi;
- tabel anggaran per kegiatan;
- breakdown akun.

Tidak perlu banyak pie chart. Gunakan bar, line, dan tabel.

---

## 10. Forms

- tinggi input: 40px;
- radius: 8px;
- border normal: `#D1D5DB`;
- focus ring tipis Primary 500;
- label selalu di atas input;
- placeholder bukan pengganti label;
- error message langsung di bawah field.

Textarea minimal 4 baris untuk isian kinerja.

---

## 11. Buttons

Primary:
- background Primary 700;
- white text;
- radius 8px.

Secondary:
- white;
- neutral border;
- ink text.

Danger:
- hanya untuk aksi destruktif;
- jangan digunakan sebagai warna navigasi.

---

## 12. Cards

Gunakan card hanya ketika grouping memang membantu.

Style:
- putih;
- border `#E5E7EB`;
- shadow sangat ringan atau tanpa shadow;
- radius 12px;
- padding 20–24px.

Dilarang:
- glassmorphism;
- blur background;
- neon glow;
- gradient biru-ungu;
- icon besar dalam lingkaran pastel untuk setiap KPI.

---

## 13. Motion

Animasi minimal:
- dropdown 120–160ms;
- modal/drawer 180–220ms;
- hover halus.

Tidak ada bouncing, floating, atau animasi dekoratif.

---

## 14. Accessibility

- contrast WCAG AA;
- focus state terlihat;
- semua form memiliki label;
- keyboard navigation;
- icon action memiliki tooltip/aria-label;
- warna bukan satu-satunya indikator informasi.

---

## 15. Responsive Behavior

### Tablet
- sidebar collapse;
- tabel tetap scrollable;
- dashboard menjadi 1–2 kolom.

### Mobile
Prioritaskan use case:
- melihat agenda;
- melihat anggaran;
- input/edit kinerja;
- upload bukti;
- lihat dokumen;
- scan QR BMN;
- helpdesk.

---

## 16. Visual Identity

Logo BAGASTA dapat mengeksplorasi konsep “rumah” secara abstrak, tetapi UI aplikasi tidak perlu dipenuhi motif rumah.

Brand application:
- logo pada sidebar/login;
- primary teal sebagai identitas;
- tagline muncul pada login dan about;
- favicon sederhana.

---

## 17. Login Page

Split layout sederhana:

```text
┌──────────────────────┬──────────────────────────────┐
│                      │                              │
│ BAGASTA              │       Masuk ke BAGASTA      │
│                      │                              │
│ Satu Portal,         │       NIP / Username        │
│ Semua Layanan        │       Password              │
│                      │                              │
│ Portal Layanan       │       [ Masuk ]             │
│ Internal BPS         │                              │
│ Kabupaten Padang     │                              │
│ Lawas                │                              │
└──────────────────────┴──────────────────────────────┘
```

Gunakan background solid/off-white dengan satu elemen grafis geometris ringan. Tidak memakai ilustrasi stock 3D.
