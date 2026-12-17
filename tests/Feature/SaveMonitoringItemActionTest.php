<?php

namespace Tests\Feature;

use App\Domain\Monitoring\Actions\SaveMonitoringItemAction;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaveMonitoringItemActionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(ModuleFolder $folder, array $overrides = []): array
    {
        return array_merge([
            'name' => 'SKP Bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => '1',
            'unit_label' => null,
            'source_folder_id' => $folder->id,
            'icon' => 'o-document-check',
            'accent' => 'bps-blue',
            'description' => null,
            'sort_order' => 0,
            'is_active' => true,
        ], $overrides);
    }

    public function test_action_membuat_slug_unik_urutan_otomatis_dan_audit(): void
    {
        $user = User::factory()->create(['username' => 'pengelola_monitoring']);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan']);
        $action = app(SaveMonitoringItemAction::class);

        $first = $action->execute($this->payload($folder), null, $user->id);
        $second = $action->execute($this->payload($folder), null, $user->id);

        $this->assertSame('skp-bulanan', $first->slug);
        $this->assertSame('skp-bulanan-2', $second->slug);
        $this->assertSame('kinerja', $first->source_module_key);
        $this->assertSame(10, $first->sort_order);
        $this->assertSame(20, $second->sort_order);
        $this->assertSame($user->id, $first->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'monitoring.item.created',
            'auditable_type' => MonitoringItem::class,
            'auditable_id' => $first->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'monitoring.item.created',
            'auditable_type' => MonitoringItem::class,
            'auditable_id' => $second->id,
        ]);
    }

    public function test_action_memperbarui_item_mempertahankan_slug_dan_mencatat_audit(): void
    {
        $user = User::factory()->create(['username' => 'pengelola_monitoring']);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan']);
        $action = app(SaveMonitoringItemAction::class);

        $item = $action->execute($this->payload($folder), null, $user->id);
        $updated = $action->execute(
            $this->payload($folder, [
                'name' => 'SKP Bulanan Wajib',
                'sort_order' => 15,
            ]),
            $item->id,
            $user->id,
        );

        $this->assertSame($item->id, $updated->id);
        $this->assertSame('skp-bulanan', $updated->slug);
        $this->assertSame('SKP Bulanan Wajib', $updated->name);
        $this->assertSame(15, $updated->sort_order);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'monitoring.item.updated',
            'auditable_type' => MonitoringItem::class,
            'auditable_id' => $item->id,
        ]);
    }
}
