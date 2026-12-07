<?php

namespace Tests\Feature;

use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Helpdesk\Models\HelpdeskCategory;
use Database\Seeders\PortalMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalMasterDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_creates_categories(): void
    {
        $this->seed(PortalMasterDataSeeder::class);
        $this->seed(PortalMasterDataSeeder::class);

        $this->assertSame(6, ArchiveCategory::count());
        $this->assertSame(11, HelpdeskCategory::count());
        $this->assertDatabaseHas('archive_categories', ['code' => 'UMUM']);
        $this->assertDatabaseHas('helpdesk_categories', ['name' => 'Jaringan']);
    }
}
