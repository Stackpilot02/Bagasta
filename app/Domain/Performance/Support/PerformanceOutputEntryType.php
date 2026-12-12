<?php

namespace App\Domain\Performance\Support;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use InvalidArgumentException;

final class PerformanceOutputEntryType
{
    private const LABELS = [
        PerformanceOutputEntry::TYPE_ACTIVITY => 'Kegiatan',
        PerformanceOutputEntry::TYPE_OBSTACLE => 'Kendala',
        PerformanceOutputEntry::TYPE_SOLUTION => 'Solusi',
        PerformanceOutputEntry::TYPE_FOLLOW_UP => 'Tindak Lanjut',
        PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP => 'Rencana Tindak Lanjut Triwulan Sebelumnya',
    ];

    /** Label ringkas untuk rekap. */
    private const SHORT_LABELS = [
        PerformanceOutputEntry::TYPE_ACTIVITY => 'Kegiatan',
        PerformanceOutputEntry::TYPE_OBSTACLE => 'Kendala',
        PerformanceOutputEntry::TYPE_SOLUTION => 'Solusi',
        PerformanceOutputEntry::TYPE_FOLLOW_UP => 'Tindak Lanjut',
        PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP => 'RTL TW Lalu',
    ];

    public static function assertValid(string $type): void
    {
        if (! array_key_exists($type, self::LABELS)) {
            throw new InvalidArgumentException('Jenis isian kinerja tidak valid.');
        }
    }

    public static function label(string $type): string
    {
        self::assertValid($type);

        return self::LABELS[$type];
    }

    public static function shortLabel(string $type): string
    {
        self::assertValid($type);

        return self::SHORT_LABELS[$type] ?? self::LABELS[$type];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return self::LABELS;
    }
}
