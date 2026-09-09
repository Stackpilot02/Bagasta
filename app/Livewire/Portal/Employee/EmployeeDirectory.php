<?php

namespace App\Livewire\Portal\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class EmployeeDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $teamId = null;

    protected $queryString = ['search', 'teamId'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['pegawai.view', 'pegawai.manage']));
    }

    public function getTeamsProperty()
    {
        return Team::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function getEmployeesProperty()
    {
        return Employee::query()
            ->with(['team', 'position', 'rank', 'grade'])
            ->where('is_active', true)
            ->when($this->teamId, fn ($q) => $q->where('team_id', $this->teamId))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('nip', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(15);
    }

    public function render(): View
    {
        return view('livewire.portal.employee.employee-directory')
            ->layout('components.layouts.portal', [
                'title' => 'Direktori Pegawai',
                'subtitle' => 'Data induk pegawai BAGASTA',
            ]);
    }
}
