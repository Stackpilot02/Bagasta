<?php

namespace Database\Seeders;

use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Database\Seeder;

class ModuleFolderSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar folder awal dari Jenis_Layanan.xlsx untuk 9 modul layanan aktif
        $foldersByModule = [
            'perlengkapan' => [
                'Kertas Kerja Kebersihan Kantor',
                'Jadwal Tugas Satpam',
            ],
            'pengumuman' => [
                'Time Line Kegiatan Subbagian Umum',
                'Link Notulen dan TOGU',
                'Link Petugas Upacara',
                'Bukti Lapor SPT',
                'Bukti Lapor LHKPN',
            ],
            'kepegawaian' => [
                'Angka Kredit Pegawai',
                'ONMADA',
                'Absensi Pegawai',
                'SK Mutasi Masuk, SK Mutasi Keluar, SK Naik Pangkat, SK KGB, SK Naik Jabatan, SPMT per Tahun',
                'Data Pegawai',
                'ABK',
                'Kompetensi Pegawai',
            ],
            'keuangan' => [
                'Dokumen SPI',
                'KLASIK',
                'Kumpulan GUP dan KKP',
                'Bundel SPM',
                'Akun SAKTI (Link Bendahara)',
                'KAK',
                'MasterPlan',
                'Kertas Kerja MasterPlan',
                'Laporan Keuangan',
                'CaLK Laporan Keuangan',
                'FA Detail Terbaru',
                'POK Terbaru',
                'Realisasi Anggaran Terbaru',
                'SPM Digital / SIKAT',
            ],
            'bmn' => [
                'Pemeliharaan Kendaraan Dinas',
                'Dokumen Lelang',
                'Dokumen Pemusnahan',
                'IMB Kantor dan Rumah Dinas',
                'Sertifikat Tanah Kantor dan Rumah Dinas',
                'BPKB Kendaraan Dinas',
                'BAST Pemegang Laptop, Kendaraan Dinas',
            ],
            'persuratan' => [
                'Inventarisir SK melalui Aplikasi Surat',
            ],
            'arsip' => [
                'Dokumen Pemusnahan',
                'SIKAT',
                'SEKAR',
            ],
            'perencanaan_hukum' => [
                'Dokumen SBM',
            ],
            'kinerja' => [
                'SKP Bulanan dan Tahunan, PPK per Tahun',
                'CKP Setiap Bulan',
                'MOU Kerjasama',
                'Penghargaan per Tahun',
                'LAKIN per Tahun, Capaian Kinerja per Triwulan, PK, Target Renstra',
                'LHE',
                'Bukti Pembinaan SAKIP',
                'Lembar Kerja Monitoring Kinerja Triwulanan',
                'Kertas Kerja Pengukuran Kinerja Triwulanan (FRA)',
            ],
        ];

        foreach ($foldersByModule as $moduleKey => $folderNames) {
            foreach ($folderNames as $name) {
                ModuleFolder::query()->firstOrCreate([
                    'module_key' => $moduleKey,
                    'parent_id' => null,
                    'name' => $name,
                ]);
            }
        }
    }
}
