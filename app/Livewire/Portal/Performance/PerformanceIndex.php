<?php

namespace App\Livewire\Portal\Performance;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Actions\ExportPerformanceWordAction;
use App\Domain\Performance\Actions\ExportPerformanceZipAction;
use App\Domain\Performance\Actions\SavePerformanceEntryAction;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\StrategicTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PerformanceIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public int $year;

    public int $quarter = 1;

    public ?int $teamLeaderId = null;

    public ?int $strategicTargetId = null;

    public ?int $performanceIndicatorId = null;

    public string $search = '';

    // modal/drawer state
    public bool $showForm = false;

    public bool $showDetail = false;

    public ?int $editingEntryId = null;

    public ?int $viewingEntryId = null;

    // form fields
    public ?int $formTargetId = null;

    public ?int $formIndicatorId = null;

    public string $formActivity = '';

    public ?string $formObstacle = null;

    public ?string $formSolution = null;

    public ?string $formFollowUpPlan = null;

    public ?string $formDeadline = null;

    public array $formPics = [];

    public array $newEvidenceFiles = [];

    public array $existingEvidenceIds = [];

    public function boot(): void
    {
        $ownsData = ! auth()->user()->hasPermissionTo('kinerja.view_all');
        if ($ownsData) {
            $this->teamLeaderId = auth()->user()->employee_id;
        } elseif ($this->teamLeaderId === null) {
            $this->teamLeaderId = auth()->user()->employee_id;
        }
    }

    public function mount(): void
    {
        $this->year = (int) date('Y');
        $this->quarter = (int) ceil((int) date('n') / 3);

        if (auth()->check()) {
            $this->teamLeaderId = auth()->user()->employee_id;
        }
    }

    public function updatedFormTargetId(): void
    {
        $this->formIndicatorId = null;
        $this->performanceIndicatorId = null;
    }

    public function updatedQuarter(): void
    {
        if ($this->quarter < 1 || $this->quarter > 4) {
            $this->quarter = 1;
        }
    }

    public function getTargetsProperty()
    {
        return StrategicTarget::query()
            ->where('year', $this->year)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    public function getTargetListProperty(): array
    {
        return $this->targets
            ->map(fn (StrategicTarget $t): array => ['id' => $t->id, 'label' => "{$t->code} - {$t->name}"])
            ->all();
    }

    public function getIndicatorsProperty()
    {
        if ($this->formTargetId === null) {
            return collect();
        }

        return PerformanceIndicator::query()
            ->where('strategic_target_id', $this->formTargetId)
            ->where('year', $this->year)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    public function getIndicatorListProperty(): array
    {
        return $this->indicators
            ->map(fn (PerformanceIndicator $i): array => ['id' => $i->id, 'label' => "{$i->code} - {$i->name}"])
            ->all();
    }

    public function getAvailableTeamLeadersProperty()
    {
        if (! auth()->user()->hasPermissionTo('kinerja.view_all')) {
            return collect();
        }

        return Employee::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function getPicsProperty()
    {
        return Employee::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function getEntriesProperty()
    {
        return PerformanceEntry::query()
            ->with(['period.teamLeader', 'strategicTarget', 'indicator', 'pics', 'evidences.file'])
            ->whereHas('period', function ($q) {
                $q->where('year', $this->year);
                $q->where('quarter', $this->quarter);

                if ($this->teamLeaderId !== null && auth()->user()->hasPermissionTo('kinerja.view_all')) {
                    $q->where('team_leader_id', $this->teamLeaderId);
                } else {
                    $q->where('team_leader_id', auth()->user()->employee_id);
                }
            })
            ->when($this->strategicTargetId, function ($q) {
                $q->where('strategic_target_id', $this->strategicTargetId);
            })
            ->when($this->performanceIndicatorId, function ($q) {
                $q->where('performance_indicator_id', $this->performanceIndicatorId);
            })
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('activity_text', 'like', $term)
                        ->orWhere('obstacle_text', 'like', $term)
                        ->orWhere('solution_text', 'like', $term)
                        ->orWhere('follow_up_plan', 'like', $term)
                        ->orWhereHas('strategicTarget', fn ($t) => $t->where('name', 'like', $term)->orWhere('code', 'like', $term))
                        ->orWhereHas('indicator', fn ($i) => $i->where('name', 'like', $term)->orWhere('code', 'like', $term))
                        ->orWhereHas('pics', fn ($p) => $p->where('employees.name', 'like', $term));
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15);
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openEditForm(int $entryId): void
    {
        $entry = PerformanceEntry::with(['pics', 'evidences.file'])->findOrFail($entryId);
        $this->ensureCanAccess($entry);

        $this->resetForm();
        $this->editingEntryId = $entry->id;
        $this->formTargetId = $entry->strategic_target_id;
        $this->formIndicatorId = $entry->performance_indicator_id;
        $this->formActivity = $entry->activity_text;
        $this->formObstacle = $entry->obstacle_text;
        $this->formSolution = $entry->solution_text;
        $this->formFollowUpPlan = $entry->follow_up_plan;
        $this->formDeadline = $entry->follow_up_deadline?->format('Y-m-d');
        $this->formPics = $entry->pics->pluck('id')->toArray();
        $this->existingEvidenceIds = $entry->evidences->pluck('performance_evidences.id')->map(fn ($id) => (int) $id)->toArray();
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openDetail(int $entryId): void
    {
        $entry = PerformanceEntry::with(['period.teamLeader', 'strategicTarget', 'indicator', 'pics', 'evidences.file'])->findOrFail($entryId);
        $this->ensureCanAccess($entry);

        $this->viewingEntryId = $entry->id;
        $this->showDetail = true;
        $this->showForm = false;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
    }

    public function closeDetail(): void
    {
        $this->showDetail = false;
        $this->viewingEntryId = null;
    }

    public function closeFormAction(): void
    {
        $this->closeForm();
    }

    public function getViewingEntryProperty(): ?PerformanceEntry
    {
        if ($this->viewingEntryId === null) {
            return null;
        }

        return PerformanceEntry::with(['period.teamLeader', 'strategicTarget', 'indicator', 'pics', 'evidences.file'])
            ->find($this->viewingEntryId);
    }

    public function getDetailEvidenceIdsProperty(): array
    {
        $entry = $this->viewingEntry;
        if (! $entry) {
            return [];
        }

        return $entry->evidences->pluck('id')->all();
    }

    public function saveEntry(): void
    {
        $teamLeaderId = (int) auth()->user()->employee_id;
        $userId = auth()->id() ? (int) auth()->id() : null;

        $this->validate([
            'formTargetId' => 'required',
            'formIndicatorId' => 'required',
            'formActivity' => 'required|string',
            'formDeadline' => 'nullable|date',
            'formPics' => 'array',
            'formPics.*' => 'integer|exists:employees,id',
            'newEvidenceFiles' => 'array',
            'newEvidenceFiles.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif|max:10240',
        ]);

        $entry = app(SavePerformanceEntryAction::class)->execute(
            [
                'id' => $this->editingEntryId,
                'year' => $this->year,
                'quarter' => $this->quarter,
                'team_leader_id' => $teamLeaderId,
                'team_id' => auth()->user()->employee?->team_id,
                'strategic_target_id' => (int) $this->formTargetId,
                'performance_indicator_id' => (int) $this->formIndicatorId,
                'activity_text' => $this->formActivity,
                'obstacle_text' => $this->formObstacle ?: null,
                'solution_text' => $this->formSolution ?: null,
                'follow_up_plan' => $this->formFollowUpPlan ?: null,
                'follow_up_deadline' => $this->formDeadline ?: null,
            ],
            $this->formPics,
            $this->newEvidenceFiles,
            $userId
        );

        $this->newEvidenceFiles = [];
        $this->closeForm();
        $this->dispatch('toast', message: $this->editingEntryId ? 'Data kinerja berhasil diperbarui.' : 'Data kinerja berhasil disimpan.');
    }

    public function deleteEntry(int $entryId): void
    {
        $entry = PerformanceEntry::with('evidences.file')->findOrFail($entryId);
        $this->ensureCanAccess($entry);

        foreach ($entry->evidences as $evidence) {
            if ($evidence->file && Storage::disk('local')->exists($evidence->file->storage_path)) {
                Storage::disk('local')->delete($evidence->file->storage_path);
            }
        }

        $entry->delete();

        if ($this->viewingEntryId === $entryId) {
            $this->closeDetail();
        }

        $this->dispatch('toast', message: 'Data kinerja berhasil dihapus.');
    }

    public function deleteEvidence(int $evidenceId): void
    {
        $evidence = PerformanceEvidence::with('file')->findOrFail($evidenceId);
        if ($evidence->file) {
            if (Storage::disk('local')->exists($evidence->file->storage_path)) {
                Storage::disk('local')->delete($evidence->file->storage_path);
            }
            $evidence->file->delete();
        }
        $evidence->delete();
    }

    public function downloadEvidence(int $evidenceId)
    {
        $evidence = PerformanceEvidence::with('entry.period', 'file')->findOrFail($evidenceId);
        $this->ensureCanAccess($evidence->entry);

        if (! $evidence->file || ! Storage::disk('local')->exists($evidence->file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('local')->download($evidence->file->storage_path, $evidence->file->original_name);
    }

    public function exportWord(): BinaryFileResponse
    {
        $this->authorizeExport();
        $path = app(ExportPerformanceWordAction::class)->execute($this->exportFilters());
        $filename = sprintf('Lembar_Kerja_Kinerja_TW%d_%d.docx', $this->quarter, $this->year);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    public function exportZip(): BinaryFileResponse
    {
        $this->authorizeExport();
        $path = app(ExportPerformanceZipAction::class)->execute($this->exportFilters());
        $filename = sprintf('Lembar_Kerja_Kinerja_TW%d_%d.zip', $this->quarter, $this->year);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    public function render(): View
    {
        return view('livewire.portal.performance.performance-index')
            ->layout('components.layouts.portal', [
                'title' => 'Kinerja Pegawai',
                'subtitle' => 'Lembar Kerja Triwulanan',
            ]);
    }

    private function exportFilters(): array
    {
        return [
            'year' => $this->year,
            'quarter' => $this->quarter,
            'team_leader_id' => $this->effectiveTeamLeaderId(),
        ];
    }

    private function effectiveTeamLeaderId(): ?int
    {
        if (auth()->user()->hasPermissionTo('kinerja.view_all')) {
            return $this->teamLeaderId;
        }

        return auth()->user()->employee_id;
    }

    private function authorizeExport(): void
    {
        if (! auth()->user()->canAny(['kinerja.export', 'kinerja.manage_entries', 'kinerja.view_all'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor data kinerja.');
        }
    }

    private function ensureCanAccess(PerformanceEntry $entry): void
    {
        if (auth()->user()->hasPermissionTo('kinerja.view_all')) {
            return;
        }

        if ($entry->period?->team_leader_id !== auth()->user()->employee_id) {
            abort(403, 'Anda tidak memiliki akses ke data tersebut.');
        }
    }

    private function resetForm(): void
    {
        $this->editingEntryId = null;
        $this->formTargetId = null;
        $this->formIndicatorId = null;
        $this->formActivity = '';
        $this->formObstacle = null;
        $this->formSolution = null;
        $this->formFollowUpPlan = null;
        $this->formDeadline = null;
        $this->formPics = [];
        $this->newEvidenceFiles = [];
        $this->existingEvidenceIds = [];
    }

    public function getDisplayDeadlineProperty(): string
    {
        $entry = $this->viewingEntry;

        if (! $entry || ! $entry->follow_up_deadline) {
            return '-';
        }

        return $entry->follow_up_deadline->format('d-m-Y');
    }
}
