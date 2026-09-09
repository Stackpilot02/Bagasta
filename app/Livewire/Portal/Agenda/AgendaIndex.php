<?php

namespace App\Livewire\Portal\Agenda;

use App\Domain\Agenda\Models\AgendaEvent;
use Livewire\Component;

class AgendaIndex extends Component
{
    public string $title = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $location = '';

    public string $category = 'umum';

    public string $description = '';

    public function create(): void
    {
        abort_unless(auth()->user()->can('agenda.manage'), 403);

        $data = $this->validate([
            'title' => 'required|string|max:255',
            'startsAt' => 'required|date',
            'endsAt' => 'nullable|date|after_or_equal:startsAt',
            'location' => 'nullable|string|max:255',
            'category' => 'required|string|max:50',
            'description' => 'nullable|string|max:2000',
        ]);

        AgendaEvent::create([
            'title' => $data['title'],
            'starts_at' => $data['startsAt'],
            'ends_at' => $data['endsAt'] ?: null,
            'location' => $data['location'] ?: null,
            'category' => $data['category'],
            'description' => $data['description'] ?: null,
            'created_by' => auth()->id(),
        ]);

        $this->reset('title', 'startsAt', 'endsAt', 'location', 'description');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('agenda.view'), 403);

        return view('livewire.portal.agenda.agenda-index', [
            'events' => AgendaEvent::query()->where('starts_at', '>=', now())->orderBy('starts_at')->limit(50)->get(),
        ])->layout('components.layouts.portal', ['title' => 'Agenda']);
    }
}
