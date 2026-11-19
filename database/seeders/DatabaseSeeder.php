<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            PortalMasterDataSeeder::class,
            EmployeeExcelSeeder::class,
            PerformanceTwIiExcelSeeder::class,
        ]);
    }
}
