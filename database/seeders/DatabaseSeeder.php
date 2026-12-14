<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            EmployeeMei2026Seeder::class,
            PortalMasterDataSeeder::class,
            ModuleFolderSeeder::class,
            MonitoringItemSeeder::class,
            EmployeeExcelSeeder::class,
            PerformanceTwIiExcelSeeder::class,
        ]);
    }
}
