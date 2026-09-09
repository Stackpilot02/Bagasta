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

    public function getStatisticsProperty(): array
    {
        $employees = Employee::query()
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->get();
        $total = $employees->count();
        $male = $employees->where('gender', 'L')->count();
        $female = $employees->where('gender', 'P')->count();

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'malePercentage' => $total ? round($male / $total * 100) : 0,
            'femalePercentage' => $total ? round($female / $total * 100) : 0,
            'education' => $employees->filter->education->countBy('education')->sortDesc(),
            'employmentStatus' => $employees->countBy('employment_status')->sortDesc(),
        ];
    }

    public function getEmployeesProperty()
    {
        return Employee::query()
            ->with(['team', 'position', 'rank', 'grade'])
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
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
                'subtitle' => 'Data induk pegawai BPS Kabupaten Padang Lawas',
            ]);
    }
}
