<?php

namespace App\Livewire\Portal\Helpdesk;

use App\Domain\Employee\Models\Employee;
use App\Domain\Helpdesk\Models\HelpdeskCategory;
use App\Domain\Helpdesk\Models\HelpdeskTicket;
use Livewire\Component;

class HelpdeskIndex extends Component
{
    public string $categoryId = '';

    public string $title = '';

    public string $description = '';

    public function create(): void
    {
        abort_unless(auth()->user()->can('helpdesk.view'), 403);

        $data = $this->validate([
            'categoryId' => 'required|integer|exists:helpdesk_categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:3000',
        ]);

        HelpdeskTicket::create([
            'ticket_number' => 'HD-'.now()->format('YmdHis').'-'.auth()->id(),
            'category_id' => $data['categoryId'],
            'requester_id' => auth()->user()->employee_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'open',
        ]);

        $this->reset('categoryId', 'title', 'description');
    }

    public function updateStatus(int $ticketId, string $status): void
    {
        abort_unless(auth()->user()->can('helpdesk.manage'), 403);

        HelpdeskTicket::findOrFail($ticketId)->update([
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? now() : null,
        ]);
    }

    public function assign(int $ticketId, int $employeeId): void
    {
        abort_unless(auth()->user()->can('helpdesk.manage'), 403);

        HelpdeskTicket::findOrFail($ticketId)->update(['assigned_to_id' => $employeeId]);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('helpdesk.view'), 403);

        return view('livewire.portal.helpdesk.helpdesk-index', [
            'categories' => HelpdeskCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::query()->where('is_active', true)->orderBy('full_name')->get(),
            'tickets' => HelpdeskTicket::query()->with('category', 'requester', 'assignedTo')->latest()->limit(50)->get(),
        ])->layout('components.layouts.portal', ['title' => 'Helpdesk']);
    }
}
