<?php

namespace App\Livewire\Portal\System;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class UserListIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()->canAny(['system.manage_users', 'system.view_audit_log']), 403);

        $users = User::query()
            ->with(['roles', 'employee.team', 'employee.position'])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('username', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->latest()
            ->paginate(15);

        return view('livewire.portal.system.user-list-index', [
            'users' => $users,
        ])->layout('components.layouts.portal', ['title' => 'Manajemen Pengguna']);
    }
}
