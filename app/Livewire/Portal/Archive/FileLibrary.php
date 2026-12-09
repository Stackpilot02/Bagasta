<?php

namespace App\Livewire\Portal\Archive;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class FileLibrary extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sourceModule = '';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public string $sort = 'desc';

    public int $perPage = 15;

    protected $queryString = ['search', 'sourceModule', 'dateFrom', 'dateTo', 'sort', 'perPage'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasPermissionTo('arsip.view'));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSourceModule(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function getFilesProperty()
    {
        return File::query()
            ->with('uploader')
            ->whereNotNull('source_module')
            ->when($this->search !== '', fn ($q) => $q->where('original_name', 'like', '%'.$this->search.'%'))
            ->when($this->sourceModule !== '', fn ($q) => $q->where('source_module', $this->sourceModule))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('updated_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('updated_at', '<=', $this->dateTo))
            ->when(
                ! auth()->user()->hasRole('Super Admin') && ! auth()->user()->hasPermissionTo('pegawai.manage'),
                fn ($q) => $q->where('visibility', '!=', 'restricted')
            )
            ->orderBy('updated_at', $this->sort === 'asc' ? 'asc' : 'desc')
            ->paginate($this->perPage);
    }

    public function getSourceOptionsProperty(): array
    {
        return FileSource::LABELS;
    }

    public function render(): View
    {
        return view('livewire.portal.archive.file-library');
    }
}
