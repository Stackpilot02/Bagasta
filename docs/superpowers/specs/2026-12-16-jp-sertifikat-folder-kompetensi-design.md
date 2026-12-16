# Desain: JP dari Sertifikat yang Diunggah ke Folder Kompetensi Pegawai (2026-12-16)

## Intent dan mengapa

Pengguna melaporkan sertifikat yang diunggah ke folder **Kompetensi Pegawai** tidak menambah jumlah JP di monitoring. Di produksi, item **JP Tahunan** bertipe `numeric` (target 20 JP, folder sumber Kompetensi Pegawai) memiliki 35 dokumen bertag pegawai + tahun 2026, tetapi 0 `monitoring_entries` dan 0 `monitoring_submissions`, sehingga semua pegawai tercatat 0 JP. Penyebabnya: unggahan dokumen di folder termonitor hanya menyimpan tag `employee_id`/`period_year`/`period_month` pada `module_documents`; form unggah tidak meminta nilai JP dan tidak membuat entri JP. Nilai JP juga tidak tersimpan di judul/deskripsi/nama berkas.

Pengguna memilih: **input Jumlah JP saat upload/edit dokumen di folder JP, langsung terhitung sebagai JP terverifikasi yang terhubung ke dokumen**.

## Tujuan

- Saat menambah atau mengedit dokumen di folder yang terhubung ke item monitoring bertipe `numeric`, form menampilkan field wajib **Jumlah <unit>** (mis. Jumlah JP) untuk setiap item numerik aktif yang folder sumbernya mencakup folder tujuan tersebut.
- Menyimpan dokumen otomatis membuat/memperbarui `MonitoringEntry` terverifikasi (`source = 'document'`) yang terhubung ke dokumen; nilai JP langsung dihitung `MonitoringProgressService` tanpa menunggu verifikasi.
- Mengedit judul/pegawai/periode/jumlah JP memperbarui entri yang sama (tidak membuat duplikat). Memindahkan dokumen keluar dari folder JP atau menghapus dokumen/folder menghapus entri tertaut sehingga total JP tidak menggantung.
- 35 dokumen lama dapat diisi JP-nya dengan membuka **Edit Metadata** dokumen lalu menyimpan Jumlah JP.
- Item dokumen dan unggahan di folder non-monitoring tidak berubah perilakunya.

## Non-goal / anti-goal

- Tidak menebak/mengekstrak JP dari isi PDF/gambar (tidak ada OCR/parser baru).
- Tidak mengubah alur usulan JP (`monitoring_submissions`), verifikasi, entri manual, atau item bertipe `document`.
- Tidak mengubah skema `module_documents`; hanya menambah kolom penghubung di `monitoring_entries`.
- Tidak mengubah tampilan besar halaman monitoring.

## Kendala

- Satu dokumen bisa berada di folder yang dipakai lebih dari satu item numerik; field dan entri dibuat per item (kunci `monitoring_item_id` + `module_document_id`).
- `module_documents` dapat dihapus lewat dokumen atau folder (`deleteWithFiles`), sehingga relasi entri harus `cascadeOnDelete`.
- Validasi JP mengikuti batas yang ada: 0,01–1.000.
- Migrasi database diperlukan (kolom nullable + index unik), sehingga integrasi lewat PR dan deploy perlu backup.

## Pendekatan yang dipertimbangkan

1. **Field JP di form dokumen + `MonitoringEntry` tertaut (`module_document_id`) (dipilih):** memakai perhitungan JP yang sudah ada, langsung terhitung, sinkron saat edit/hapus, tanpa mengubah logika monitoring.
2. **Membuat usulan pending dari unggahan:** JP belum terhitung sampai diverifikasi pengelola; menambah langkah bagi pengguna yang meminta "langsung terhitung".
3. **Menyimpan JP di `module_documents` lalu menjumlahkan dokumen di layanan progres:** mencampur dua sumber perhitungan JP (entry dan dokumen), lebih rawan dobel dengan entri manual/usulan.

## Desain implementasi

- Migrasi baru: tambah `module_document_id` nullable ke `monitoring_entries` dengan foreign key ke `module_documents` (`cascadeOnDelete`) dan unique `(module_document_id, monitoring_item_id)`.
- `MonitoringEntry`: tambah relasi `document()`.
- `ModuleFolderManager`:
  - Properti `documentJpValues` (array `monitoring_item_id => nilai`) + properti terhitung `numericMonitoringItems` untuk folder tujuan (item aktif bertipe numeric yang `folderIds()` memuat `targetFolderId`).
  - `openUploadDocument`/`resetDocumentForm`: kosongkan `documentJpValues`.
  - `openEditDocument`: isi `documentJpValues` dari entri tertaut dokumen (bila ada).
  - `saveDocument`: validasi `documentJpValues.<id>` `required|numeric|min:0.01|max:1000` untuk setiap item numerik terkait; setelah dokumen tersimpan, dalam transaksi yang sama `updateOrCreate` `MonitoringEntry` per item (`monitoring_item_id`, `module_document_id`, `employee_id`, `period_year`, `period_month`, `title`, `value`, `source='document'`, `recorded_by`), dan hapus entri tertaut untuk item yang tidak lagi berlaku (dokumen pindah folder).
  - `deleteDocument`/`deleteFolder`: entri tertaut terhapus lewat cascade FK.
- View modal upload/edit: tampilkan input angka "Jumlah <unit_label>" untuk setiap item di `numericMonitoringItems` beserta pesan error.
- Test:
  - Unggah dokumen di folder JP tanpa jumlah JP → error validasi, tidak ada dokumen/entri.
  - Unggah dengan JP 8 → dokumen + satu `MonitoringEntry` (`source=document`, tertaut) dan `MonitoringProgressService::statusFor` bernilai 8.
  - Edit JP 8 → 10 → tetap satu entri, nilai 10.
  - Hapus dokumen → entri tertaut ikut terhapus.
  - Pindah dokumen ke folder non-JP → entri tertaut terhapus.
  - Dokumen lama tanpa JP dapat diedit dan menambah entri; folder/item dokumen tidak terpengaruh.
- PRD ditambah catatan aditif (9.22).

## Yang tersisa untuk implementasi

- Tulis migrasi, ubah model/komponen/view, test TDD, jalankan suite penuh + Pint + build, review independen, lalu integrasi/deploy dengan backup database.
