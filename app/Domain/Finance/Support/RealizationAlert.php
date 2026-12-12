<?php

namespace App\Domain\Finance\Support;

class RealizationAlert
{
    public const LOW_THRESHOLD = 50.0;

    public const WATCH_THRESHOLD = 75.0;

    public static function level(float $persentase): ?string
    {
        if ($persentase < self::LOW_THRESHOLD) {
            return 'red';
        }

        if ($persentase < self::WATCH_THRESHOLD) {
            return 'orange';
        }

        return null;
    }

    public static function label(string $level): string
    {
        return match ($level) {
            'red' => 'Realisasi rendah',
            'orange' => 'Perlu perhatian',
            default => '',
        };
    }
}
