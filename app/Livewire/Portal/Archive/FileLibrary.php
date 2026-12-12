<?php

namespace App\Livewire\Portal\Archive;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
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
        $dateFrom = $this->validDate($this->dateFrom);
        $dateTo = $this->validDate($this->dateTo);

        return File::query()
            ->with('uploader')
            ->whereNotNull('source_module')
            ->when($this->search !== '', fn ($q) => $q->where('original_name', 'like', '%'.$this->search.'%'))
            ->when($this->sourceModule !== '', fn ($q) => $q->where('source_module', $this->sourceModule))
            ->when($dateFrom, fn ($q) => $q->whereDate('updated_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('updated_at', '<=', $dateTo))
            // Berkas transaksi keuangan/kinerja hanya tampil bila terdaftar sebagai dokumen folder.
            ->where(function ($q) {
                $q->whereNotIn('source_module', FileSource::ARCHIVE_EXCLUDED)
                    ->orWhereIn('id', ModuleDocument::query()->whereNotNull('file_id')->select('file_id'));
            })
            ->when(
                ! auth()->user()->hasRole('Super Admin') && ! auth()->user()->hasPermissionTo('pegawai.manage'),
                fn ($q) => $q->where('visibility', '!=', 'restricted')
                    ->whereNotIn('source_module', FileSource::RESTRICTED)
            )
            ->orderBy('updated_at', $this->sort === 'asc' ? 'asc' : 'desc')
            ->paginate(max(1, min($this->perPage, 100)));
    }

    private function validDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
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
