<?php

namespace App\Domain\Innovation\Support;

final class InnovationCatalog
{
    private const CATEGORIES = [
        'internal' => 'Inovasi Internal',
        'external' => 'Inovasi Eksternal',
        'pusat' => 'Inovasi Pusat',
    ];

    private const ICONS = [
        'beaker' => 'Lab & Riset',
        'bolt' => 'Energi & Cepat',
        'building-office-2' => 'Organisasi',
        'chart-bar' => 'Data & Analitik',
        'cloud' => 'Layanan Digital',
        'document-chart-bar' => 'Dokumen & Laporan',
        'globe-alt' => 'Web & Jaringan',
        'light-bulb' => 'Gagasan',
        'rocket-launch' => 'Inovasi',
        'sparkles' => 'Kreatif',
        'wrench-screwdriver' => 'Alat Kerja',
    ];

    private const ACCENTS = [
        'blue' => 'Biru',
        'green' => 'Hijau',
        'orange' => 'Jingga',
        'purple' => 'Ungu',
        'red' => 'Merah',
    ];

    private const ACCENT_CLASSES = [
        'blue' => ['bar' => 'bg-bps-blue-600', 'icon' => 'bg-bps-blue-50 text-bps-blue-700 ring-bps-blue-100', 'band' => 'from-bps-blue-50 via-white to-bps-blue-100 text-bps-blue-600'],
        'green' => ['bar' => 'bg-bps-green-600', 'icon' => 'bg-bps-green-50 text-bps-green-700 ring-bps-green-100', 'band' => 'from-bps-green-50 via-white to-bps-green-100 text-bps-green-600'],
        'orange' => ['bar' => 'bg-bps-orange-500', 'icon' => 'bg-bps-orange-50 text-bps-orange-700 ring-bps-orange-100', 'band' => 'from-bps-orange-50 via-white to-bps-orange-100 text-bps-orange-600'],
        'purple' => ['bar' => 'bg-purple-600', 'icon' => 'bg-purple-50 text-purple-700 ring-purple-100', 'band' => 'from-purple-50 via-white to-purple-100 text-purple-600'],
        'red' => ['bar' => 'bg-red-600', 'icon' => 'bg-red-50 text-red-700 ring-red-100', 'band' => 'from-red-50 via-white to-red-100 text-red-600'],
    ];

    public static function categories(): array
    {
        return self::CATEGORIES;
    }

    public static function icons(): array
    {
        return self::ICONS;
    }

    public static function accents(): array
    {
        return self::ACCENTS;
    }

    public static function isValidCategory(string $category): bool
    {
        return array_key_exists($category, self::CATEGORIES);
    }

    public static function isValidIcon(string $icon): bool
    {
        return array_key_exists($icon, self::ICONS);
    }

    public static function isValidAccent(string $accent): bool
    {
        return array_key_exists($accent, self::ACCENTS);
    }

    public static function accentClasses(string $accent): array
    {
        return self::ACCENT_CLASSES[$accent] ?? self::ACCENT_CLASSES['blue'];
    }
}
