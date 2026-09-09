<?php

namespace App\Livewire\Portal\PlanningLegal;

use App\Domain\PlanningLegal\Models\LegalDocument;
use Livewire\Component;
use Livewire\WithPagination;

class PlanningLegalIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()->canAny(['perencanaan_hukum.view', 'perencanaan_hukum.manage']), 403);

        $documents = LegalDocument::query()
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('document_number', 'like', '%'.$this->search.'%'))
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->latest()
            ->paginate(15);

        return view('livewire.portal.planning-legal.planning-legal-index', [
            'documents' => $documents,
        ])->layout('components.layouts.portal', ['title' => 'Perencanaan & Produk Hukum']);
    }
}
