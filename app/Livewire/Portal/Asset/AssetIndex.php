<?php

namespace App\Livewire\Portal\Asset;

use App\Domain\Asset\Models\Asset;
use App\Domain\Asset\Models\Room;
use App\Domain\Employee\Models\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class AssetIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $condition = '';

    public ?int $roomId = null;

    // Modal state
    public bool $showForm = false;

    public ?int $editingId = null;

    // Form fields
    public string $assetCode = '';

    public string $nup = '';

    public string $name = '';

    public ?string $brand = null;

    public ?string $typeModel = null;

    public ?int $acquisitionYear = null;

    public ?float $acquisitionValue = null;

    public ?int $formRoomId = null;

    public ?int $responsibleEmployeeId = null;

    public string $formCondition = 'Baik';

    public ?string $notes = null;

    protected $queryString = ['search', 'condition', 'roomId'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['bmn.view', 'bmn.manage']));
    }

    public function getRoomsProperty()
    {
        return Room::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function getEmployeesProperty()
    {
        return Employee::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function getAssetsProperty()
    {
        return Asset::query()
            ->with(['room', 'responsibleEmployee'])
            ->when($this->condition !== '', fn ($q) => $q->where('condition', $this->condition))
            ->when($this->roomId, fn ($q) => $q->where('room_id', $this->roomId))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('asset_code', 'like', $term)
                        ->orWhere('nup', 'like', $term)
                        ->orWhere('brand', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeManage();
        $asset = Asset::findOrFail($id);

        $this->editingId = $asset->id;
        $this->assetCode = $asset->asset_code;
        $this->nup = $asset->nup;
        $this->name = $asset->name;
        $this->brand = $asset->brand;
        $this->typeModel = $asset->type_model;
        $this->acquisitionYear = $asset->acquisition_year;
        $this->acquisitionValue = $asset->acquisition_value ? (float) $asset->acquisition_value : null;
        $this->formRoomId = $asset->room_id;
        $this->responsibleEmployeeId = $asset->responsible_employee_id;
        $this->formCondition = $asset->condition;
        $this->notes = $asset->notes;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeManage();

        $this->validate([
            'assetCode' => 'required|string|max:100',
            'nup' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:100',
            'typeModel' => 'nullable|string|max:150',
            'acquisitionYear' => 'nullable|integer',
            'acquisitionValue' => 'nullable|numeric|min:0',
            'formRoomId' => 'nullable|exists:rooms,id',
            'responsibleEmployeeId' => 'nullable|exists:employees,id',
            'formCondition' => 'required|string|max:30',
            'notes' => 'nullable|string',
        ]);

        Asset::updateOrCreate(
            ['id' => $this->editingId],
            [
                'asset_code' => $this->assetCode,
                'nup' => $this->nup,
                'name' => $this->name,
                'brand' => $this->brand ?: null,
                'type_model' => $this->typeModel ?: null,
                'acquisition_year' => $this->acquisitionYear ?: null,
                'acquisition_value' => $this->acquisitionValue ?: null,
                'room_id' => $this->formRoomId ?: null,
                'responsible_employee_id' => $this->responsibleEmployeeId ?: null,
                'condition' => $this->formCondition,
                'notes' => $this->notes ?: null,
            ]
        );

        $this->closeForm();
        $this->dispatch('toast', message: 'Data aset BMN berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();
        Asset::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'Data aset BMN berhasil dihapus.');
    }

    public function render(): View
    {
        return view('livewire.portal.asset.asset-index')
            ->layout('components.layouts.portal', [
                'title' => 'Barang Milik Negara (BMN)',
                'subtitle' => 'Inventaris aset kantor',
            ]);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('bmn.manage'), 403, 'Akses ditolak.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->assetCode = '';
        $this->nup = '';
        $this->name = '';
        $this->brand = null;
        $this->typeModel = null;
        $this->acquisitionYear = null;
        $this->acquisitionValue = null;
        $this->formRoomId = null;
        $this->responsibleEmployeeId = null;
        $this->formCondition = 'Baik';
        $this->notes = null;
    }
}
