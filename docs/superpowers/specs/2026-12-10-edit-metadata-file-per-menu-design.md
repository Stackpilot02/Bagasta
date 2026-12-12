# Desain: Edit Metadata File per Menu

## Intent

Setiap menu yang mengunggah dokumen administratif menyediakan aksi **Edit** pada dokumen yang sudah ada, agar pengguna dapat memperbaiki nomor, tanggal, judul, atau metadata lain tanpa harus mengunggah ulang file.

## Pendekatan yang dipilih

### A — Edit metadata pada menu asal file

Tombol Edit berada pada daftar dokumen di menu yang menyimpan record pemilik file. Form edit memakai model dan otorisasi menu tersebut. Perubahan hanya menyentuh metadata record dan/atau tautan eksternal.

### Alternatif yang tidak dipilih

- Editor terpusat pada Semua Berkas: metadata setiap modul berbeda dan dapat tidak sinkron dengan record pemiliknya.
- Editor terpusat yang mengarahkan ke menu asal: alurnya lebih besar dan tidak memberi manfaat yang cukup dibanding tombol Edit langsung pada menu asal.

## Cakupan

### Termasuk

- Arsip: judul, nomor, tanggal, kategori, deskripsi, tautan.
- Pusat Dokumen: nama, jenis, versi, tautan.
- Persuratan: nomor, tanggal, tanggal diterima/berangkat/kembali sesuai jenis surat, subjek, pihak, dan metadata surat lain yang sudah tersedia pada form.
- Kepegawaian: jenis, nomor, tanggal, masa berlaku, catatan; file lama tetap sama.
- Perencanaan & Hukum: kategori, nomor, judul, tanggal terbit, tanggal berlaku, versi, catatan, status, tautan.
- Folder Dokumen: judul, deskripsi, folder, tautan; file lama tetap sama.

### Dikecualikan atas permintaan pengguna

- Keuangan/Revisi: panel revisi sengaja tidak ditampilkan lagi di dashboard Keuangan (hanya Impor FA), sehingga dokumen revisi tidak memiliki menu asal yang dapat dibuka untuk edit metadata. Fitur edit revisi tidak disertakan.

### Tidak termasuk

- Impor FA: file merupakan sumber proses impor, bukan dokumen administratif dengan nomor/tanggal.
- Lampiran bukti kinerja dan file proses impor lain: metadata mengikuti entri/proses induknya dan tidak dibuatkan editor file generik.
- Perubahan schema database dan dependency baru.
- Penggantian atau penghapusan file fisik sebagai bagian dari aksi Edit metadata.

## Perilaku UI

- **Semua Berkas** di menu Arsip hanya menyediakan view, preview, unduh, dan salin tautan; tidak ada tombol atau modal Edit di sana.
- Fitur Edit tetap tersedia pada daftar dokumen di menu asal file tersebut.
- Setiap daftar dokumen asal yang termasuk cakupan memiliki tombol **Edit**.
- Form Edit membuka metadata saat ini.
- Saat menyimpan, file ID, path, checksum, dan isi file lama tidak berubah.
- Validasi dan permission menu asal tetap berlaku.
- Jika metadata memiliki field nomor/tanggal, field tersebut diberi label dan input yang jelas.
- Aksi Edit memiliki state loading dan pesan sukses/gagal yang eksplisit.

## Keamanan dan integritas data

- Method edit dan save melakukan otorisasi pada permission menu asal.
- Record yang diedit dibatasi pada modul/relasi yang sedang dibuka.
- Tidak menerima ID file/record tanpa verifikasi relasi pemiliknya.
- Test memastikan metadata berubah pada record yang sama dan file lama tetap ada dengan isi yang sama.

## Rencana pengujian

- Test regresi per menu untuk membuka Edit, mengubah nomor/tanggal atau metadata utama, lalu memastikan file ID/path/isi tetap sama.
- Test permission untuk memastikan pengguna tanpa permission manage tidak dapat membuka atau menyimpan edit.
- Test validasi tanggal/nomor dan relasi record.
- Test regresi bahwa menu yang tidak termasuk cakupan, khususnya Impor FA, tidak berubah.

## Batasan implementasi

Implementasi dilakukan bertahap per menu dengan pola Livewire yang sudah ada. Tidak ada migrasi database. Perubahan requirement ini perlu dicatat secara aditif pada `PRD.md` setelah desain disetujui.
