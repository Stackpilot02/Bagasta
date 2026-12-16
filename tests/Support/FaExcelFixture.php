<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

final class FaExcelFixture
{
    /** @param array<string, mixed> $overrides */
    public static function make(array $overrides = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'fa_test_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);

        $tahun = $overrides['tahun'] ?? 2026;
        $kolomWajib = $overrides['kolom_wajib'] ?? null;
        $rows = array_fill(0, 9, []);
        $rows[0] = [0 => $overrides['header_pertama'] ?? 'LAPORAN KETERSEDIAAN DANA DETAIL TA '.$tahun];
        $rows[2] = [0 => $overrides['periode'] ?? 'Periode Desember '.$tahun];
        $rows[6] = [
            0 => 'Uraian',
            17 => $kolomWajib ?? 'Pagu Revisi',
            19 => 'Lock Pagu',
            21 => 'Realisasi TA '.$tahun,
            28 => $kolomWajib ?? 'SISA ANGGARAN',
        ];
        $rows[7] = [21 => 'Periode Lalu', 22 => 'Periode Ini', 25 => 's.d. Periode', 28 => '%'];
        $rows[8] = [
            0 => 'JUMLAH SELURUHNYA',
            16 => 8521801000,
            18 => array_key_exists('total_lock', $overrides) ? $overrides['total_lock'] : 1795000,
            22 => array_key_exists('total_realisasi_lalu', $overrides) ? $overrides['total_realisasi_lalu'] : 7986001513,
            23 => array_key_exists('total_realisasi_ini', $overrides) ? $overrides['total_realisasi_ini'] : 105565614,
            24 => array_key_exists('total_realisasi', $overrides) ? $overrides['total_realisasi'] : 8091567127,
            28 => 0.9495,
            29 => 428438873,
        ];

        $summary = [
            ['GG', 'Program Penyediaan dan Pelayanan Informasi Statistik', 'program', 5213138000, 1795000, 4940488120, 101209900, 5041698020, 0.9671, 169644980],
            ['GG.2897', 'Diseminasi, Pemberdayaan, dan Evaluasi', 'kegiatan', 2020000, 0, 716000, 640000, 1356000, 0.6713, 664000],
            ['GG.2898', 'Penyediaan dan Pengembangan Statistik Neraca', 'kegiatan', 11041000, 0, 9254000, 0, 9254000, 0.8381, 1787000],
            ['GG.2899', 'Penyediaan dan Pengembangan Statistik Produksi', 'kegiatan', 7460000, 1795000, 0, 3578000, 3578000, 0.4796, 2087000],
            ['GG.2900', 'Pengembangan Metodologi Statistik', 'kegiatan', 727000, 0, 0, 120000, 120000, 0.1651, 607000],
            ['GG.2901', 'Pengembangan Sistem Informasi Statistik', 'kegiatan', 5314000, 0, 4706500, 0, 4706500, 0.8857, 607500],
            ['GG.2902', 'Penyediaan dan Pengembangan Statistik Distribusi', 'kegiatan', 3792756000, 0, 3773696885, 0, 3773696885, 0.9950, 19059115],
            ['GG.2903', 'Penyediaan dan Pengembangan Statistik Harga', 'kegiatan', 404410000, 0, 366996805, 0, 366996805, 0.9075, 37413195],
            ['GG.2904', 'Penyediaan dan Pengembangan Statistik Industri', 'kegiatan', 46791000, 0, 32674600, 0, 32674600, 0.6983, 14116400],
            ['GG.2905', 'Penyediaan dan Pengembangan Statistik Kependudukan', 'kegiatan', 162769000, 0, 160190504, 0, 160190504, 0.9842, 2578496],
            ['GG.2906', 'Penyediaan dan Pengembangan Statistik Kesejahteraan', 'kegiatan', 378077000, 0, 369161752, 0, 369161752, 0.9764, 8915248],
            ['GG.2907', 'Penyediaan dan Pengembangan Statistik Ketahanan Sosial', 'kegiatan', 65486000, 0, 59468998, 0, 59468998, 0.9081, 6017002],
            ['GG.2908', 'Penyediaan dan Pengembangan Statistik Jasa', 'kegiatan', 15094000, 0, 13535492, 0, 13535492, 0.8967, 1558508],
            ['GG.2909', 'Penyediaan dan Pengembangan Statistik Peternakan', 'kegiatan', 30895000, 0, 20350000, 0, 20350000, 0.6587, 10545000],
            ['GG.2910', 'Penyediaan dan Pengembangan Statistik Tanaman Pangan', 'kegiatan', 100001000, 0, 100000518, 0, 100000518, 1.0, 482],
            ['GG.8130', 'Penyediaan dan Pengembangan Statistik Sumber Daya Hayati', 'kegiatan', 185784000, 0, 131371966, 0, 131371966, 0.7071, 54412034],
            ['GG.8131', 'Penyediaan dan Pengembangan Statistik Sumber Daya Mineral', 'kegiatan', 4513000, 0, 4489000, 0, 4489000, 0.9947, 24000],
            ['FAN.ZZ1', 'Pemenuhan Prioritas Direktif Presiden', 'kegiatan', 680326000, 0, 664206089, 0, 664206089, 0.9763, 16119911],
            ['WA.2886', 'Dukungan Manajemen dan Pelaksanaan Tugas Teknis Lainnya', 'kegiatan', 3308663000, 0, 3045513393, 4355714, 3049869107, 0.9218, 258793893],
            ['EBD.955', 'Layanan Manajemen Keuangan', 'kegiatan', 8767000, 0, 7350000, 0, 7350000, 0.8384, 1417000],
        ];

        foreach ($summary as $item) {
            $rows[] = self::dataRow($item);
        }
        $rows[] = [1 => '*Lock Pagu adalah jumlah pagu yang sedang dalam proses usulan revisi DIPA atau POK.'];
        foreach ($overrides['tambah_baris'] ?? [] as $item) {
            $rows[] = self::dataRow([$item[0], $item[1], $item[2], 1, 0, 0, 0, 1, 1, 0]);
        }

        if (! empty($overrides['baris_awal'])) {
            // Baris pengantar/kop di atas judul untuk menguji deteksi judul yang tidak di baris pertama.
            $rows = array_merge($overrides['baris_awal'], $rows);
        }

        foreach ($rows as $row) {
            $values = array_fill(0, 31, null);
            foreach ($row as $index => $value) {
                $values[$index] = $value;
            }
            $writer->addRow(Row::fromValues($values));
        }
        $writer->close();

        return new UploadedFile($path, 'Laporan Fa(asli).xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /** @param array<int, mixed> $item */
    private static function dataRow(array $item): array
    {
        return [1 => $item[0], 3 => $item[1], 16 => $item[3], 18 => $item[4], 22 => $item[5], 23 => $item[6], 25 => $item[7], 28 => $item[8], 30 => $item[9]];
    }
}
