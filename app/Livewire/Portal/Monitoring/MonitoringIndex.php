<?php

namespace App\Livewire\Portal\Monitoring;

use App\Domain\Monitoring\Models\MonitoringItem;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class MonitoringIndex extends Component
{
    public ?int $itemId = null;

    public int $year;

    public int $month;

    public ?int $teamId = null;

    public string $search = '';

    public function mount(?int $itemId = null, ?int $year = null, ?int $month = null): void
    {
        abort_unless(auth()->user()->can('monitoring.view'), 403);

        $now = now()->timezone('Asia/Jakarta');
        $this->year = $year ?? (int) $now->format('Y');
        $this->month = $month ?? (int) $now->format('n');

        // Mendukung tautan dari kartu Dashboard: /monitoring?item=slug-item.
        $requestedSlug = (string) request()->query('item', '');
        $requested = $requestedSlug !== ''
            ? MonitoringItem::query()->where('slug', $requestedSlug)->first()
            : null;

        $this->itemId = $itemId
            ?? $requested?->id
            ?? MonitoringItem::query()->active()->orderBy('sort_order')->value('id');
    }

    public function render(): View
    {
        return view('livewire.portal.monitoring.monitoring-index', [
            'items' => MonitoringItem::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
        ])->layout('components.layouts.portal', ['title' => 'Monitoring']);
    }
}
