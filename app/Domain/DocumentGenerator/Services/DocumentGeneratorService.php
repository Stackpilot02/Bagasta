<?php

namespace App\Domain\DocumentGenerator\Services;

use Carbon\Carbon;
use InvalidArgumentException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class DocumentGeneratorService
{
    public const TYPES = [
        'laporan_lembur' => 'Laporan Hasil Pelaksanaan Lembur',
        'surat_perintah_lembur' => 'Surat Perintah Kerja Lembur',
        'surat_tugas' => 'Surat Tugas',
        'daftar_hadir_lembur' => 'Daftar Hadir Pelaksanaan Lembur',
    ];

    public function generate(string $type, array $data): string
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new InvalidArgumentException("Jenis dokumen tidak dikenal: {$type}");
        }

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $this->writeHeader($section);

        match ($type) {
            'laporan_lembur' => $this->buildLaporanLembur($section, $data),
            'surat_perintah_lembur' => $this->buildSuratPerintahLembur($section, $data),
            'surat_tugas' => $this->buildSuratTugas($section, $data),
            'daftar_hadir_lembur' => $this->buildDaftarHadirLembur($section, $data),
        };

        $phpWord->getDocInfo()->setTitle(self::TYPES[$type]);

        $temporary = tempnam(sys_get_temp_dir(), 'bagasta_');
        $path = $temporary.'.docx';
        @unlink($temporary);

        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return $path;
    }

    private function writeHeader($section): void
    {
        $section->addText('PEMERINTAH KABUPATEN PADANG LAWAS', ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText('BADAN PUSAT STATISTIK KABUPATEN PADANG LAWAS', ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addText(str_repeat('=', 70), ['size' => 11], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);
    }

    private function writeTitle($section, string $title): void
    {
        $section->addText($title, ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);
    }

    private function writeLabel($section, string $label, string $value): void
    {
        $run = $section->addTextRun();
        $run->addText($label.': ', ['bold' => true]);
        $run->addText($value);
    }

    private function writeSignature($section, array $data, string $role): void
    {
        $date = $this->formatDate($data['date'] ?? null);
        $place = $data['place'] ?? 'Padang Lawas';

        $section->addTextBreak(1);
        $section->addText($place.', '.$date, [], ['alignment' => Jc::RIGHT]);
        $section->addText($role, [], ['alignment' => Jc::RIGHT]);
        $section->addTextBreak(3);
        $section->addText($data['employee_name'] ?? '-', ['bold' => true, 'underline' => 'single'], ['alignment' => Jc::RIGHT]);
        $section->addText('NIP. '.($data['employee_nip'] ?? '-'), [], ['alignment' => Jc::RIGHT]);
    }

    private function buildLaporanLembur($section, array $data): void
    {
        $this->writeTitle($section, 'LAPORAN HASIL PELAKSANAAN LEMBUR');

        $this->writeLabel($section, 'Nomor', $data['number'] ?? '-');
        $this->writeLabel($section, 'Nama', $data['employee_name'] ?? '-');
        $this->writeLabel($section, 'NIP', $data['employee_nip'] ?? '-');
        $this->writeLabel($section, 'Tanggal Pelaksanaan', $this->formatDate($data['date'] ?? null));
        $this->writeLabel($section, 'Waktu Pelaksanaan', ($data['start_time'] ?? '-').' s.d. '.($data['end_time'] ?? '-'));
        $this->writeLabel($section, 'Tujuan Pelaksanaan', $data['purpose'] ?? '-');
        $this->writeLabel($section, 'Hasil Pelaksanaan', $data['result'] ?? '-');

        if (! empty($data['documentations'])) {
            $section->addTextBreak(1);
            $section->addText('Dokumentasi Pelaksanaan:', ['bold' => true]);
            $section->addTextBreak(1);

            foreach (array_values($data['documentations']) as $index => $imagePath) {
                try {
                    if (! is_string($imagePath) || ! is_file($imagePath)) {
                        continue;
                    }

                    $section->addImage($imagePath, ['width' => 140, 'height' => 100, 'alignment' => Jc::CENTER]);
                    $section->addText('Gambar '.($index + 1), ['italic' => true, 'size' => 9], ['alignment' => Jc::CENTER]);
                    $section->addTextBreak(1);
                } catch (\Throwable) {
                    $section->addText('Dokumentasi '.($index + 1).' tidak dapat ditampilkan.', ['italic' => true, 'size' => 9]);
                }
            }
        }

        $this->writeSignature($section, $data, 'Yang Melaksanakan Lembur');
    }

    private function buildSuratPerintahLembur($section, array $data): void
    {
        $this->writeTitle($section, 'SURAT PERINTAH KERJA LEMBUR');
        $section->addText('Nomor: '.($data['number'] ?? '-'), [], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $section->addText('Kepala Badan Pusat Statistik Kabupaten Padang Lawas menugaskan kepada:');
        $section->addTextBreak(1);

        $this->writeLabel($section, 'Nama', $data['employee_name'] ?? '-');
        $this->writeLabel($section, 'NIP', $data['employee_nip'] ?? '-');
        $section->addTextBreak(1);

        $section->addText(
            'Untuk melaksanakan kerja lembur pada tanggal '.$this->formatDate($data['date'] ?? null).
            ' pukul '.($data['start_time'] ?? '-').' s.d. '.($data['end_time'] ?? '-').
            ' dengan tujuan: '.($data['purpose'] ?? '-').'.'
        );
        $section->addTextBreak(1);
        $section->addText('Demikian surat perintah ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.');

        $this->writeSignature($section, $data, 'Kepala Badan Pusat Statistik Kabupaten Padang Lawas');
    }

    private function buildSuratTugas($section, array $data): void
    {
        $this->writeTitle($section, 'SURAT TUGAS');
        $section->addText('Nomor: '.($data['number'] ?? '-'), [], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $section->addText('Yang bertanda tangan di bawah ini menugaskan kepada:');
        $section->addTextBreak(1);

        $this->writeLabel($section, 'Nama', $data['employee_name'] ?? '-');
        $this->writeLabel($section, 'NIP', $data['employee_nip'] ?? '-');
        $section->addTextBreak(1);

        $section->addText('Untuk melaksanakan tugas pada tanggal '.$this->formatDate($data['date'] ?? null).' dengan uraian sebagai berikut:');
        $section->addText($data['purpose'] ?? '-', [], ['indentation' => ['left' => 720]]);
        $section->addTextBreak(1);
        $section->addText('Demikian surat tugas ini dibuat untuk dilaksanakan sebagaimana mestinya.');

        $this->writeSignature($section, $data, 'Kepala Badan Pusat Statistik Kabupaten Padang Lawas');
    }

    private function buildDaftarHadirLembur($section, array $data): void
    {
        $this->writeTitle($section, 'DAFTAR HADIR PELAKSANAAN LEMBUR');

        $this->writeLabel($section, 'Nomor', $data['number'] ?? '-');
        $this->writeLabel($section, 'Tanggal', $this->formatDate($data['date'] ?? null));
        $this->writeLabel($section, 'Waktu', ($data['start_time'] ?? '-').' s.d. '.($data['end_time'] ?? '-'));
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 80]);
        $table->addRow();
        foreach (['No', 'Nama', 'NIP', 'Jam Hadir', 'Tanda Tangan'] as $heading) {
            $table->addCell(1800, ['bgColor' => 'E5E7EB'])->addText($heading, ['bold' => true], ['alignment' => Jc::CENTER]);
        }

        $table->addRow(700);
        $table->addCell(900)->addText('1', [], ['alignment' => Jc::CENTER]);
        $table->addCell(2600)->addText($data['employee_name'] ?? '-');
        $table->addCell(2200)->addText($data['employee_nip'] ?? '-');
        $table->addCell(1400)->addText($data['start_time'] ?? '-', [], ['alignment' => Jc::CENTER]);
        $table->addCell(1800)->addText('');

        $this->writeSignature($section, $data, 'Kepala Badan Pusat Statistik Kabupaten Padang Lawas');
    }

    private function formatDate(?string $date): string
    {
        if (blank($date)) {
            return '-';
        }

        try {
            return Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable) {
            return $date;
        }
    }
}
