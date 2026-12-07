<?php

namespace App\Livewire\Portal\Documentation;

use App\Domain\Documentation\Models\Activity;
use App\Domain\Documentation\Models\ActivityDocumentation;
use Livewire\Component;

class DocumentationIndex extends Component
{
    public string $activityId = '';

    public string $title = '';

    public string $description = '';

    public function create(): void
    {
        abort_unless(auth()->user()->can('dokumentasi.manage'), 403);

        $data = $this->validate([
            'activityId' => 'required|integer|exists:activities,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);

        ActivityDocumentation::create([
            'activity_id' => $data['activityId'],
            'title' => $data['title'],
            'description' => $data['description'] ?: null,
            'created_by' => auth()->user()->getKey(),
        ]);

        $this->reset('activityId', 'title', 'description');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('dokumentasi.view'), 403);

        return view('livewire.portal.documentation.documentation-index', [
            'activities' => Activity::query()->with('documentations.media')->latest()->limit(50)->get(),
        ])->layout('components.layouts.portal', ['title' => 'Dokumentasi Kegiatan']);
    }
}
