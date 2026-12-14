# Desain perbaikan kartu inovasi

## Intent

Merapikan kartu inovasi di BAGASTA Generator agar kartu dinamis tampil konsisten dengan Generator Lembur dan tidak membuat toolbar pengelola bertabrakan dengan ikon.

## Masalah yang terlihat

Di produksi, kartu dinamis kehilangan kepala visual 16:9 sehingga toolbar berada di atas ikon dan badan kartu menyisakan ruang kosong besar. Template sudah mendefinisikan kelas visual baru, tetapi aset CSS hasil build perlu dipastikan ikut dipublikasikan.

## Pendekatan yang dipilih

Mempertahankan struktur kartu 16:9 yang sudah ada, memperjelas panel aksen dan ruang ikon, memindahkan toolbar CRUD ke area kontrol di bawah judul, serta menyertakan aset CSS hasil build saat deployment. Pendekatan tanpa panel visual tidak dipilih karena tidak memenuhi tujuan keseragaman dengan Generator Lembur. Penambahan ilustrasi per kartu tidak dipilih karena menambah aset dan scope tanpa diperlukan untuk memperbaiki masalah.

## Target perubahan

- Kepala kartu dinamis tetap rasio 16:9 dan menggunakan kelas visual yang tersedia di CSS produksi.
- Ikon berada di tengah panel dengan ruang aman dan kontras yang jelas.
- Judul dan deskripsi tetap dibatasi agar tinggi isi konsisten.
- Tombol pembuka tetap dipin di bagian bawah.
- Kontrol nonaktifkan/edit/hapus dipindahkan dari panel visual ke toolbar kecil di bawah judul; permission dan action Livewire tidak berubah.
- Tes feature mengunci keberadaan panel visual, CTA, dan toolbar admin pada konteks yang tepat.
- Aset CSS hasil build diverifikasi dan ikut dideploy bersama Blade/PHP.

## Non-goals dan batasan

- Tidak mengubah tabel `innovations`, data produksi, URL, permission, atau route.
- Tidak menambah dependency atau aset ilustrasi baru.
- Tidak mengubah kartu Generator Lembur selain penyesuaian visual yang diperlukan agar satu bahasa desain.
