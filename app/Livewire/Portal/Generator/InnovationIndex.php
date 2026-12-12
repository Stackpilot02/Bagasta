<?php

namespace App\Livewire\Portal\Generator;

use App\Domain\Innovation\Models\Innovation;
use App\Domain\Innovation\Support\InnovationCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class InnovationIndex extends Component
{
    public string $activeTab = 'internal';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $formCategory = 'internal';

    public string $formTitle = '';

    public string $formDescription = '';

    public string $formUrl = '';

    public string $formIcon = 'rocket-launch';

    public string $formAccent = 'blue';

    public int $formSortOrder = 0;

    public bool $formIsActive = true;

    public function mount(): void
    {
        $this->ensureCanView();
    }

    public function selectTab(string $category): void
    {
        $this->activeTab = InnovationCatalog::isValidCategory($category) ? $category : 'internal';
    }

    public function getInnovationsProperty()
    {
        return Innovation::query()
            ->where('category', $this->activeTab)
            ->when(! $this->canManage(), fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function getCategoriesProperty(): array
    {
        return InnovationCatalog::categories();
    }

    public function getIconsProperty(): array
    {
        return InnovationCatalog::icons();
    }

    public function getAccentsProperty(): array
    {
        return InnovationCatalog::accents();
    }

    public function getCanManageProperty(): bool
    {
        return $this->canManage();
    }

    public function openCreate(): void
    {
        $this->ensureCanManage();

        $this->resetForm();
        $this->formCategory = $this->activeTab;
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->ensureCanManage();

        $innovation = Innovation::findOrFail($id);

        $this->resetForm();
        $this->editingId = $innovation->id;
        $this->formCategory = $innovation->category;
        $this->formTitle = $innovation->title;
        $this->formDescription = $innovation->description ?? '';
        $this->formUrl = $innovation->url;
        $this->formIcon = $innovation->icon;
        $this->formAccent = $innovation->accent;
        $this->formSortOrder = $innovation->sort_order;
        $this->formIsActive = $innovation->is_active;
        $this->showFormModal = true;
    }

    public function closeForm(): void
    {
        $this->showFormModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function saveInnovation(): void
    {
        $this->ensureCanManage();

        $data = $this->validate([
            'formCategory' => ['required', Rule::in(array_keys(InnovationCatalog::categories()))],
            'formTitle' => ['required', 'string', 'max:150'],
            'formDescription' => ['nullable', 'string', 'max:500'],
            'formUrl' => ['required', 'url:http,https', 'max:500'],
            'formIcon' => ['required', Rule::in(array_keys(InnovationCatalog::icons()))],
            'formAccent' => ['required', Rule::in(array_keys(InnovationCatalog::accents()))],
            'formSortOrder' => ['required', 'integer', 'min:0', 'max:9999'],
            'formIsActive' => ['boolean'],
        ]);

        $payload = [
            'category' => $data['formCategory'],
            'title' => $data['formTitle'],
            'description' => $data['formDescription'] ?: null,
            'url' => $data['formUrl'],
            'icon' => $data['formIcon'],
            'accent' => $data['formAccent'],
            'sort_order' => $data['formSortOrder'],
            'is_active' => $data['formIsActive'],
        ];

        if ($this->editingId) {
            Innovation::findOrFail($this->editingId)->update($payload);
        } else {
            Innovation::create($payload);
        }

        $this->activeTab = $data['formCategory'];
        $this->closeForm();
        session()->flash('success', 'Kartu inovasi berhasil disimpan.');
    }

    public function toggleActive(int $id): void
    {
        $this->ensureCanManage();

        $innovation = Innovation::findOrFail($id);
        $innovation->update(['is_active' => ! $innovation->is_active]);

        session()->flash('success', 'Status kartu inovasi diperbarui.');
    }

    public function deleteInnovation(int $id): void
    {
        $this->ensureCanManage();

        Innovation::findOrFail($id)->delete();

        session()->flash('success', 'Kartu inovasi berhasil dihapus.');
    }

    public function render(): View
    {
        $this->ensureCanView();

        return view('livewire.portal.generator.innovation-index')
            ->layout('components.layouts.portal', ['title' => 'BAGASTA Generator']);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->formCategory = $this->activeTab;
        $this->formTitle = '';
        $this->formDescription = '';
        $this->formUrl = '';
        $this->formIcon = 'rocket-launch';
        $this->formAccent = 'blue';
        $this->formSortOrder = 0;
        $this->formIsActive = true;
    }

    private function canManage(): bool
    {
        return auth()->user()?->hasPermissionTo('generator.manage') ?? false;
    }

    private function ensureCanView(): void
    {
        abort_unless(
            auth()->user()?->canAny(['generator.use', 'generator.manage']),
            403,
            'Anda tidak memiliki akses ke BAGASTA Generator.',
        );
    }

    private function ensureCanManage(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki akses untuk mengelola kartu inovasi.');
    }
}
