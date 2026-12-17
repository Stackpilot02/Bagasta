<?php

namespace App\Domain\Monitoring\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Support\Str;

/**
 * Membuat atau memperbarui master item monitoring, termasuk slug unik,
 * kunci modul sumber dari folder, urutan otomatis, dan catatan audit.
 */
class SaveMonitoringItemAction
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?int $editingItemId = null, ?int $createdBy = null): MonitoringItem
    {
        $folder = ! empty($data['source_folder_id'])
            ? ModuleFolder::find($data['source_folder_id'])
            : null;

        $payload = [
            'name' => $data['name'],
            'type' => $data['type'],
            'period_type' => $data['period_type'],
            'target_value' => $data['target_value'],
            'unit_label' => ($data['unit_label'] ?? null) ?: null,
            'source_folder_id' => $folder?->id,
            'source_module_key' => $folder?->module_key,
            'icon' => $data['icon'] ?? 'o-clipboard-document-check',
            'accent' => $data['accent'] ?? 'bps-blue',
            'description' => ($data['description'] ?? null) ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        $actorId = $createdBy ?? auth()->id();

        if ($editingItemId !== null) {
            $item = MonitoringItem::findOrFail($editingItemId);
            // Slug dipertahankan agar tautan ?item=slug yang sudah dibagikan tidak rusak.
            $item->update($payload);
            $this->audit->record('monitoring.item.updated', $item, $actorId);

            return $item;
        }

        // Urutan otomatis di akhir daftar bila pengguna tidak mengisinya.
        if ($payload['sort_order'] === 0) {
            $payload['sort_order'] = ((int) MonitoringItem::max('sort_order')) + 10;
        }

        $payload['slug'] = $this->uniqueSlug((string) $data['name']);
        $payload['created_by'] = $actorId;

        $item = MonitoringItem::create($payload);
        $this->audit->record('monitoring.item.created', $item, $actorId);

        return $item;
    }

    /**
     * Membuat slug unik; dipakai hanya saat membuat item baru.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item-monitoring';
        $slug = $base;
        $suffix = 2;

        while (MonitoringItem::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
