<?php

namespace App\Domain\Correspondence\Services;

use App\Domain\Correspondence\Models\DutyLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Models\SkLetter;
use App\Domain\Correspondence\Models\SpdLetter;

/**
 * Menghasilkan pratinjau nomor surat berdasarkan jenis dan tanggal surat.
 */
class LetterNumberGenerator
{
    public function preview(string $letterType, ?string $letterDate, ?string $referenceCode = null): ?string
    {
        $year = $letterDate ? date('Y', strtotime($letterDate)) : date('Y');
        $month = $letterDate ? date('m', strtotime($letterDate)) : date('m');

        return match ($letterType) {
            'outgoing' => $this->outgoingNumber($year, $referenceCode),
            'sk' => $this->skNumber($year),
            'spd' => $this->spdNumber($year, $month),
            'duty' => $this->dutyNumber($year, $month),
            default => null,
        };
    }

    private function outgoingNumber(string $year, ?string $referenceCode): string
    {
        $count = OutgoingLetter::whereYear('letter_date', $year)->count() + 1;
        $padded = str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        $ref = $referenceCode ?: 'KU.320';

        return "B-{$padded}/1221/{$ref}/{$year}";
    }

    private function skNumber(string $year): string
    {
        $count = SkLetter::whereYear('letter_date', $year)->count() + 1;
        $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        return "{$padded} Tahun {$year}";
    }

    private function spdNumber(string $year, string $month): string
    {
        $count = SpdLetter::whereYear('letter_date', $year)->count() + 1;
        $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        return "{$padded}/1221/SPD/{$month}/{$year}";
    }

    private function dutyNumber(string $year, string $month): string
    {
        $count = DutyLetter::whereYear('letter_date', $year)->count() + 1;
        $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        return "{$padded}/1221/{$month}/{$year}";
    }
}
