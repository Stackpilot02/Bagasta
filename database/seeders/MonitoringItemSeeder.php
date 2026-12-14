<?php

namespace Database\Seeders;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Database\Seeder;

/**
 * Mengisi item monitoring kepatuhan bawaan. Idempoten: perubahan admin
 * tidak tertimpa karena hanya membuat item yang slug-nya belum ada.
 */
class MonitoringItemSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            [
                'slug' => 'skp-bulanan',
                'name' => 'SKP Bulanan',
                'type' => MonitoringItem::TYPE_DOCUMENT,
                'period_type' => MonitoringItem::PERIOD_MONTHLY,
                'target_value' => 1,
                'source_module_key' => 'kinerja',
                'folder_name' => 'SKP Bulanan dan Tahunan, PPK per Tahun',
                // Folder di produksi pernah diganti nama; cocokkan juga nama penggantinya.
                'folder_aliases' => ['SKP dan PPK Pegawai', 'SKP Bulanan'],
                'icon' => 'o-document-check',
                'accent' => 'bps-blue',
                'sort_order' => 10,
                'description' => 'Kewajiban mengunggah SKP bulanan pada modul Kinerja Pegawai.',
            ],
            [
                'slug' => 'jp-tahunan',
                'name' => 'JP Tahunan',
                'type' => MonitoringItem::TYPE_NUMERIC,
                'period_type' => MonitoringItem::PERIOD_YEARLY,
                'target_value' => 20,
                'unit_label' => 'JP',
                'source_module_key' => 'kepegawaian',
                'folder_name' => 'Kompetensi Pegawai',
                'icon' => 'o-academic-cap',
                'accent' => 'bps-green',
                'sort_order' => 20,
                'description' => 'Target 20 Jam Pelajaran pengembangan kompetensi per tahun; bukti tersimpan di folder Kompetensi Pegawai.',
            ],
            [
                'slug' => 'spt-tahunan',
                'name' => 'Bukti Lapor SPT',
                'type' => MonitoringItem::TYPE_DOCUMENT,
                'period_type' => MonitoringItem::PERIOD_YEARLY,
                'target_value' => 1,
                'source_module_key' => 'pengumuman',
                'folder_name' => 'Bukti Lapor SPT',
                'icon' => 'o-receipt-percent',
                'accent' => 'bps-orange',
                'sort_order' => 30,
                'description' => 'Kewajiban mengunggah bukti lapor SPT tahunan.',
            ],
            [
                'slug' => 'absensi-bulanan',
                'name' => 'Absensi Pegawai',
                'type' => MonitoringItem::TYPE_DOCUMENT,
                'period_type' => MonitoringItem::PERIOD_MONTHLY,
                'target_value' => 1,
                'source_module_key' => 'kepegawaian',
                'folder_name' => 'Absensi Pegawai',
                'icon' => 'o-calendar-days',
                'accent' => 'bps-blue',
                'sort_order' => 40,
                'description' => 'Kewajiban mengunggah rekap absensi bulanan.',
            ],
        ];

        foreach ($definitions as $definition) {
            $folderName = $definition['folder_name'];
            $sourceModuleKey = $definition['source_module_key'];

            $folder = null;
            foreach (array_merge([$folderName], $definition['folder_aliases'] ?? []) as $candidate) {
                $folder = ModuleFolder::query()
                    ->where('module_key', $sourceModuleKey)
                    ->where('name', $candidate)
                    ->first();

                if ($folder) {
                    break;
                }
            }

            // Lewati item bila folder sumber belum tersedia agar seeder aman dijalankan bertahap.
            if (! $folder) {
                continue;
            }

            $attributes = $definition;
            unset($attributes['folder_name'], $attributes['folder_aliases']);
            $attributes['source_folder_id'] = $folder->id;
            $attributes['is_active'] = true;

            $item = MonitoringItem::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                $attributes,
            );

            // Lengkapi baris lama yang dibuat saat kolom sumber belum diisi.
            if ($item->source_module_key === null) {
                $item->update(['source_module_key' => $sourceModuleKey]);
            }
        }
    }
}
