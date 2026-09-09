<?php

namespace App\Livewire\Portal\DocumentCenter;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use Livewire\Component;

class DocumentCenterIndex extends Component
{
    public string $search = '';

    public function render()
    {
        abort_unless(auth()->user()->canAny(['generator.use', 'generator.manage', 'file.download']), 403);

        return view('livewire.portal.document-center.document-center-index', [
            'templates' => DocumentTemplate::query()
                ->with('templateFile')
                ->where('is_active', true)
                ->when($this->search, fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")))
                ->orderBy('name')
                ->limit(50)
                ->get(),
        ])->layout('components.layouts.portal', ['title' => 'Pusat Dokumen']);
    }
}
