<?php

namespace App\Livewire\Portal\Supply;

use App\Domain\Employee\Models\Employee;
use App\Domain\Supply\Models\SupplyItem;
use App\Domain\Supply\Models\SupplyMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class SupplyIndex extends Component
{
    public string $search = '';

    public bool $showForm = false;

    // Movement form
    public ?int $itemId = null;

    public string $movementType = 'IN';

    public string $quantity = '';

    public ?string $movementDate = null;

    public ?int $employeeId = null;

    public ?string $reference = null;

    public ?string $notes = null;

    protected $queryString = ['search'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['perlengkapan.view', 'perlengkapan.manage']));
        $this->movementDate = date('Y-m-d');
    }

    public function getItemsProperty()
    {
        return SupplyItem::query()
            ->where('is_active', true)
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
            })
            ->orderBy('name')
            ->get()
            ->map(function (SupplyItem $item) {
                $item->stock = $this->stockFor($item->id);

                return $item;
            });
    }

    public function getEmployeesProperty()
    {
        return Employee::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function openForm(): void
    {
        $this->authorizeManage();
        $this->movementType = 'IN';
        $this->quantity = '';
        $this->reference = null;
        $this->notes = null;
        $this->employeeId = null;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->reset(['itemId', 'movementType', 'quantity', 'reference', 'notes', 'employeeId']);
    }

    public function saveMovement(): void
    {
        $this->authorizeManage();

        $this->validate([
            'itemId' => 'required|exists:supply_items,id',
            'movementType' => 'required|in:IN,OUT,ADJUSTMENT',
            'quantity' => 'required|numeric|min:0.01',
            'movementDate' => 'required|date',
            'employeeId' => 'nullable|exists:employees,id',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        SupplyMovement::create([
            'supply_item_id' => $this->itemId,
            'movement_type' => $this->movementType,
            'quantity' => (float) $this->quantity,
            'movement_date' => $this->movementDate,
            'employee_id' => $this->employeeId ?: null,
            'reference' => $this->reference ?: null,
            'notes' => $this->notes ?: null,
            'created_by' => auth()->user()->getKey(),
        ]);

        $this->closeForm();
        $this->dispatch('toast', message: 'Pergerakan stok berhasil dicatat.');
    }

    public function render(): View
    {
        return view('livewire.portal.supply.supply-index')
            ->layout('components.layouts.portal', [
                'title' => 'Perlengkapan & Rumah Tangga',
                'subtitle' => 'Ringkasan stok barang berdasarkan pergerakan',
            ]);
    }

    // ponytail: ADJUSTMENT dihitung menambah stok; tingkatkan ke nilai bertanda bila bisnis memerlukan arah koreksi dua arah.
    private function stockFor(int $itemId): float
    {
        $signs = ['IN' => 1, 'OUT' => -1, 'ADJUSTMENT' => 1];

        return (float) SupplyMovement::query()
            ->where('supply_item_id', $itemId)
            ->get()
            ->each(fn ($m) => $m->signed = $signs[$m->movement_type] ?? 0)
            ->sum(fn ($m) => (float) $m->quantity * $m->signed);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('perlengkapan.manage'), 403, 'Akses ditolak.');
    }
}
