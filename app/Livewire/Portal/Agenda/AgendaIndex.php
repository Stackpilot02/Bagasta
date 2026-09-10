<?php

namespace App\Livewire\Portal\Agenda;

use App\Domain\Agenda\Models\AgendaEvent;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Livewire\Component;

class AgendaIndex extends Component
{
    public int $year;

    public int $month;

    public string $selectedDate = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $location = '';

    public string $category = 'rapat';

    public string $description = '';

    public function mount(): void
    {
        $now = now();
        $this->year = (int) $now->format('Y');
        $this->month = (int) $now->format('n');
        $this->selectedDate = $now->format('Y-m-d');
    }

    public function prevMonth(): void
    {
        if ($this->month === 1) {
            $this->month = 12;
            $this->year--;
        } else {
            $this->month--;
        }
    }

    public function nextMonth(): void
    {
        if ($this->month === 12) {
            $this->month = 1;
            $this->year++;
        } else {
            $this->month++;
        }
    }

    public function goToToday(): void
    {
        $now = now();
        $this->year = (int) $now->format('Y');
        $this->month = (int) $now->format('n');
        $this->selectedDate = $now->format('Y-m-d');
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function openCreate(?string $date = null): void
    {
        abort_unless(auth()->user()->can('agenda.manage'), 403);

        $this->resetForm();
        $targetDate = $date ?: ($this->selectedDate ?: now()->format('Y-m-d'));
        $this->startsAt = $targetDate . 'T09:00';
        $this->endsAt = $targetDate . 'T10:00';
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(auth()->user()->can('agenda.manage'), 403);

        $event = AgendaEvent::findOrFail($id);
        $this->editingId = $event->id;
        $this->title = $event->title;
        $this->startsAt = $event->starts_at->format('Y-m-d\TH:i');
        $this->endsAt = $event->ends_at ? $event->ends_at->format('Y-m-d\TH:i') : '';
        $this->location = $event->location ?? '';
        $this->category = $event->category;
        $this->description = $event->description ?? '';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->startsAt = '';
        $this->endsAt = '';
        $this->location = '';
        $this->category = 'rapat';
        $this->description = '';
    }

    public function save(): void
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

        $payload = [
            'title' => $data['title'],
            'starts_at' => $data['startsAt'],
            'ends_at' => $data['endsAt'] ?: null,
            'location' => $data['location'] ?: null,
            'category' => $data['category'],
            'description' => $data['description'] ?: null,
        ];

        if ($this->editingId) {
            $event = AgendaEvent::findOrFail($this->editingId);
            $event->update($payload);
        } else {
            $payload['created_by'] = auth()->user()->getKey();
            AgendaEvent::create($payload);
        }

        $this->closeForm();
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('agenda.manage'), 403);

        AgendaEvent::findOrFail($id)->delete();
    }

    public function render()
    {
        abort_unless(auth()->user()->can('agenda.view'), 403);

        $firstDayOfMonth = Carbon::createFromDate($this->year, $this->month, 1)->locale('id');
        $startGrid = $firstDayOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endGrid = $firstDayOfMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $eventsInRange = AgendaEvent::query()
            ->whereBetween('starts_at', [$startGrid->copy()->startOfDay(), $endGrid->copy()->endOfDay()])
            ->orderBy('starts_at')
            ->get();

        $eventsByDate = $eventsInRange->groupBy(fn ($e) => $e->starts_at->format('Y-m-d'));

        $categoryMeta = [
            'rapat' => ['tint' => 'bg-primary-50', 'dot' => 'bg-primary-500', 'text' => 'bg-primary-50 text-primary-700', 'label' => 'Rapat'],
            'pelatihan' => ['tint' => 'bg-violet-50', 'dot' => 'bg-violet-500', 'text' => 'bg-violet-50 text-violet-700', 'label' => 'Pelatihan'],
            'deadline' => ['tint' => 'bg-rose-50', 'dot' => 'bg-rose-500', 'text' => 'bg-rose-50 text-rose-700', 'label' => 'Deadline'],
            'pendataan' => ['tint' => 'bg-teal-50', 'dot' => 'bg-teal-500', 'text' => 'bg-teal-50 text-teal-700', 'label' => 'Pendataan'],
            'perjalanan_dinas' => ['tint' => 'bg-amber-50', 'dot' => 'bg-amber-500', 'text' => 'bg-amber-50 text-amber-700', 'label' => 'Perjalanan Dinas'],
            'kegiatan_pimpinan' => ['tint' => 'bg-indigo-50', 'dot' => 'bg-indigo-500', 'text' => 'bg-indigo-50 text-indigo-700', 'label' => 'Kegiatan Pimpinan'],
            'umum' => ['tint' => 'bg-surface-100', 'dot' => 'bg-ink-400', 'text' => 'bg-surface-100 text-ink-600', 'label' => 'Umum'],
        ];

        $calendarDays = [];
        $period = CarbonPeriod::create($startGrid, $endGrid);
        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $dayEvents = $eventsByDate->get($dateStr, collect());
            $dayCats = $dayEvents->pluck('category')->unique()->values()->all();
            $calendarDays[] = [
                'date' => $dateStr,
                'dayNumber' => (int) $date->format('j'),
                'isCurrentMonth' => (int) $date->format('n') === $this->month,
                'isToday' => $date->isToday(),
                'isSelected' => $dateStr === $this->selectedDate,
                'events' => $dayEvents,
                'hasEvents' => $dayEvents->isNotEmpty(),
                'categoryDots' => array_slice($dayCats, 0, 4),
                'eventCount' => $dayEvents->count(),
            ];
        }

        $selectedDateCarbon = $this->selectedDate ? Carbon::parse($this->selectedDate)->locale('id') : null;
        $selectedDateEvents = $this->selectedDate
            ? AgendaEvent::query()->whereDate('starts_at', $this->selectedDate)->orderBy('starts_at')->get()
            : collect();

        $upcomingEvents = AgendaEvent::query()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        return view('livewire.portal.agenda.agenda-index', [
            'firstDayOfMonth' => $firstDayOfMonth,
            'calendarDays' => $calendarDays,
            'selectedDateCarbon' => $selectedDateCarbon,
            'selectedDateEvents' => $selectedDateEvents,
            'upcomingEvents' => $upcomingEvents,
            'categoryMeta' => $categoryMeta,
        ])->layout('components.layouts.portal', ['title' => 'Agenda']);
    }
}
