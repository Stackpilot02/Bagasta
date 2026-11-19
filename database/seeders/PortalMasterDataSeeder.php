<?php

namespace Database\Seeders;

use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Helpdesk\Models\HelpdeskCategory;
use Illuminate\Database\Seeder;

class PortalMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $archiveCategories = [
            ['code' => 'UMUM', 'name' => 'Umum'],
            ['code' => 'KEP', 'name' => 'Kepegawaian'],
            ['code' => 'KEU', 'name' => 'Keuangan'],
            ['code' => 'PERENC', 'name' => 'Perencanaan'],
            ['code' => 'SOP', 'name' => 'Standar Operasional Prosedur'],
            ['code' => 'LAIN', 'name' => 'Lainnya'],
        ];

        foreach ($archiveCategories as $category) {
            ArchiveCategory::query()->updateOrCreate(
                ['code' => $category['code']],
                ['name' => $category['name']]
            );
        }

        $helpdeskCategories = [
            'IT',
            'Jaringan',
            'Komputer',
            'Printer',
            'BMN',
            'ATK',
            'Kendaraan',
            'Ruangan',
            'Kepegawaian',
            'Keuangan',
            'Lainnya',
        ];

        foreach ($helpdeskCategories as $name) {
            HelpdeskCategory::query()->updateOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }
}
