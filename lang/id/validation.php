<?php

return [
    // Pesan gagal unggah Livewire/PHP (mis. HTTP 413 saat melebihi batas server).
    'uploaded' => 'Berkas gagal diunggah. Pastikan ukuran tiap berkas maksimal 25 MB dan total berkas dalam satu kali unggah tidak melebihi batas server.',

    'max' => [
        'file' => 'Ukuran :attribute melebihi batas maksimal (:max KB).',
        'array' => 'Jumlah :attribute maksimal :max item.',
    ],

    'mimes' => 'Tipe :attribute tidak didukung.',

    'attributes' => [
        'fileUpload' => 'berkas',
        'fileUploads' => 'berkas',
        'fileUploads.*' => 'berkas',
        'files' => 'berkas',
        'files.*' => 'berkas',
    ],
];
