<?php

namespace Tests\Feature;

use App\Domain\Documentation\Models\Activity;
use App\Domain\Supply\Models\SupplyItem;
use App\Domain\Supply\Models\SupplyMovement;
use App\Livewire\Portal\Announcement\AnnouncementIndex;
use App\Livewire\Portal\Documentation\DocumentationIndex;
use App\Livewire\Portal\Supply\SupplyIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Memastikan kolom foreign key ke tabel users terisi id numerik,
 * bukan username (User::getAuthIdentifierName mengembalikan 'username').
 */
class UserAttributionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'perlengkapan.view',
            'perlengkapan.manage',
            'dokumentasi.view',
            'dokumentasi.manage',
            'pengumuman.view',
            'pengumuman.manage',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function test_supply_movement_records_numeric_user_id(): void
    {
        $user = User::factory()->create(['username' => 'petugas_supply']);
        $user->givePermissionTo(['perlengkapan.view', 'perlengkapan.manage']);

        $item = SupplyItem::create([
            'code' => 'ATK-01',
            'name' => 'Kertas HVS',
            'unit' => 'rim',
            'minimum_stock' => 0,
            'is_active' => true,
        ]);

        Livewire::actingAs($user)->test(SupplyIndex::class)
            ->set('itemId', $item->id)
            ->set('movementType', 'IN')
            ->set('quantity', '5')
            ->set('movementDate', now()->toDateString())
            ->call('saveMovement')
            ->assertHasNoErrors();

        $movement = SupplyMovement::firstOrFail();

        $this->assertSame($user->id, (int) $movement->created_by);
    }

    public function test_activity_documentation_records_numeric_user_id(): void
    {
        $user = User::factory()->create(['username' => 'petugas_dokumentasi']);
        $user->givePermissionTo(['dokumentasi.view', 'dokumentasi.manage']);

        $activity = Activity::create([
            'code' => 'ACT-01',
            'name' => 'Rapat Koordinasi Bulanan',
        ]);

        Livewire::actingAs($user)->test(DocumentationIndex::class)
            ->set('activityId', (string) $activity->id)
            ->set('title', 'Dokumentasi Rapat Koordinasi')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('activity_documentations', [
            'activity_id' => $activity->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_announcement_records_numeric_user_id(): void
    {
        $user = User::factory()->create(['username' => 'petugas_pengumuman']);
        $user->givePermissionTo(['pengumuman.view', 'pengumuman.manage']);

        Livewire::actingAs($user)->test(AnnouncementIndex::class)
            ->set('title', 'Informasi Lembur Akhir Tahun')
            ->set('body', 'Lembur dilaksanakan pada 20 Desember 2026.')
            ->set('priority', 'normal')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Informasi Lembur Akhir Tahun',
            'created_by' => $user->id,
        ]);
    }
}
