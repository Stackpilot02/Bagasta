<?php

namespace App\Livewire\Portal\Performance;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Actions\DeletePerformanceOutputEntryAction;
use App\Domain\Performance\Actions\ExportPerformanceOutputWordAction;
use App\Domain\Performance\Actions\SavePerformanceOutputEntryAction;
use App\Domain\Performance\Actions\SavePerformancePeriodOutputAction;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PerformanceIndex extends Component
{
    use WithFileUploads;

    public int $year;

    public int $quarter = 1;

    public ?int $teamLeaderId = null;

    public ?int $strategicTargetId = null;

    public ?int $performanceIndicatorId = null;

    // Form RO periode
    public bool $showRoForm = false;

    public ?int $editingPeriodOutputId = null;

    public ?int $formTargetId = null;

    public ?int $formIndicatorId = null;

    public ?int $formOutputId = null;

    public ?int $formPicId = null;

    public ?string $formRoDeadline = null;

    // Form baris isian
    public bool $showItemForm = false;

    public ?int $editingItemId = null;

    public ?int $itemPeriodOutputId = null;

    public string $itemType = PerformanceOutputEntry::TYPE_ACTIVITY;

    public string $formItemContent = '';

    public array $newItemEvidenceFiles = [];

    public ?int $viewingItemId = null;

    public function boot(): void
    {
        if (! auth()->user()->hasPermissionTo('kinerja.view_all')) {
            $this->teamLeaderId = auth()->user()->employee_id;
        }
    }

    public function mount(): void
    {
        $this->year = (int) date('Y');
        $this->quarter = (int) ceil((int) date('n') / 3);

        if (auth()->check() && ! auth()->user()->hasPermissionTo('kinerja.view_all')) {
            $this->teamLeaderId = auth()->user()->employee_id;
        }
    }

    public function updatedYear(): void
    {
        $this->strategicTargetId = null;
        $this->performanceIndicatorId = null;
        $this->formTargetId = null;
        $this->formIndicatorId = null;
        $this->formOutputId = null;
    }

    public function updatedStrategicTargetId(): void
    {
        $this->performanceIndicatorId = null;
    }

    public function updatedQuarter(): void
    {
        if ($this->quarter < 1 || $this->quarter > 4) {
            $this->quarter = 1;
        }
    }

    public function updatedFormTargetId(): void
    {
        $this->formIndicatorId = null;
        $this->formOutputId = null;
    }

    public function updatedFormIndicatorId(): void
    {
        $this->formOutputId = null;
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
            ->map(fn (StrategicTarget $t): array => ['id' => $t->id, 'label' => "{$t->display_code} - {$t->name}"])
            ->all();
    }

    /**
     * IKU pada filter mengikuti Sasaran Strategis yang dipilih.
     */
    public function getIndicatorsProperty()
    {
        if ($this->strategicTargetId === null) {
            return collect();
        }

        return PerformanceIndicator::query()
            ->where('strategic_target_id', $this->strategicTargetId)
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

    /**
     * IKU pada form RO mengikuti Sasaran Strategis pada form tersebut.
     */
    public function getFormIndicatorsProperty()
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

    public function getFormIndicatorListProperty(): array
    {
        return $this->formIndicators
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

    public function getPerformanceOutputTypesProperty(): array
    {
        return PerformanceOutputEntryType::labels();
    }

    public function getAvailableOutputsProperty()
    {
        if ($this->formIndicatorId === null) {
            return collect();
        }

        return PerformanceOutput::query()
            ->where('performance_indicator_id', $this->formIndicatorId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    public function getPeriodOutputsProperty()
    {
        // Tampilkan RO hanya setelah IKU dipilih agar tidak menumpuk
        // seluruh RO lintas sasaran pada satu layar.
        if ($this->performanceIndicatorId === null) {
            return collect();
        }

        return $this->outputsQuery()
            ->with(['period.teamLeader', 'output.indicator.strategicTarget', 'pic', 'entries.evidences.file'])
            ->whereHas('output', fn ($output) => $output->where('performance_indicator_id', $this->performanceIndicatorId))
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * Rekap satu baris per RO yang sudah punya isian, tanpa perlu memilih IKU.
     */
    public function getFilledOutputRecapProperty(): array
    {
        $types = array_keys(PerformanceOutputEntryType::labels());

        return $this->outputsQuery()
            ->with(['output.indicator.strategicTarget', 'pic', 'entries'])
            ->when($this->performanceIndicatorId, fn ($query) => $query->whereHas('output', fn ($output) => $output->where('performance_indicator_id', $this->performanceIndicatorId)))
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn (PerformancePeriodOutput $periodOutput) => $periodOutput->entries->isNotEmpty())
            ->map(function (PerformancePeriodOutput $periodOutput) use ($types): array {
                $counts = array_fill_keys($types, 0);
                foreach ($periodOutput->entries as $entry) {
                    $counts[$entry->type] = ($counts[$entry->type] ?? 0) + 1;
                }

                return [
                    'period_output_id' => $periodOutput->id,
                    'target_id' => $periodOutput->output->indicator->strategic_target_id,
                    'indicator_id' => $periodOutput->output->performance_indicator_id,
                    'indicator_code' => $periodOutput->output->indicator->code,
                    'indicator_name' => $periodOutput->output->indicator->name,
                    'output_code' => $periodOutput->output->code,
                    'output_name' => $periodOutput->output->name,
                    'pic_name' => $periodOutput->pic?->name,
                    'counts' => $counts,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Buka kartu RO dari rekap: setel filter Sasaran + IKU lalu minta browser menggulir.
     */
    public function openRecapRo(int $periodOutputId): void
    {
        $periodOutput = $this->findAccessiblePeriodOutput($periodOutputId);

        $this->strategicTargetId = $periodOutput->output->indicator->strategic_target_id;
        $this->performanceIndicatorId = $periodOutput->output->performance_indicator_id;

        $this->dispatch('scroll-to-performance-output', id: 'performance-output-'.$periodOutput->id);
    }

    /**
     * Query dasar RO periode yang menghormati filter dan aturan akses.
     */
    private function outputsQuery()
    {
        return PerformancePeriodOutput::query()
            ->whereHas('period', function ($query) {
                $query->where('year', $this->year)->where('quarter', $this->quarter);

                $teamLeaderId = $this->effectiveTeamLeaderId();
                $employeeId = (int) auth()->user()->employee_id;

                $query->where(function ($periodQuery) use ($teamLeaderId, $employeeId) {
                    if ($teamLeaderId !== null) {
                        $periodQuery->where('team_leader_id', $teamLeaderId);
                    }

                    // PIC tetap dapat melihat RO yang ditugaskan kepadanya
                    // meskipun periode tersebut milik Ketua Tim lain.
                    if (! auth()->user()->hasPermissionTo('kinerja.view_all') && $employeeId > 0) {
                        $periodQuery->orWhereHas(
                            'periodOutputs',
                            fn ($outputQuery) => $outputQuery->where('pic_id', $employeeId),
                        );
                    }
                });
            })
            ->when($this->strategicTargetId, fn ($query) => $query->whereHas('output.indicator', fn ($indicator) => $indicator->where('strategic_target_id', $this->strategicTargetId)));
    }

    public function openRoForm(): void
    {
        $this->ensureCanManageEntries();

        abort_unless(
            $this->strategicTargetId !== null && $this->performanceIndicatorId !== null,
            422,
            'Pilih Sasaran Strategis dan IKU terlebih dahulu.',
        );

        $this->resetRoForm();
        $this->formTargetId = $this->strategicTargetId;
        $this->formIndicatorId = $this->performanceIndicatorId;
        $this->showRoForm = true;
    }

    public function openEditRoForm(int $periodOutputId): void
    {
        $periodOutput = $this->findAccessiblePeriodOutput($periodOutputId);
        $this->ensureCanManageEntries();

        $this->resetRoForm();
        $this->editingPeriodOutputId = $periodOutput->id;
        $this->formTargetId = $periodOutput->output->indicator->strategic_target_id;
        $this->formIndicatorId = $periodOutput->output->performance_indicator_id;
        $this->formOutputId = $periodOutput->performance_output_id;
        $this->formPicId = $periodOutput->pic_id;
        $this->formRoDeadline = $periodOutput->follow_up_deadline?->format('Y-m-d');
        $this->showRoForm = true;
    }

    public function closeRoForm(): void
    {
        $this->showRoForm = false;
        $this->resetRoForm();
    }

    public function saveRo(): void
    {
        $this->ensureCanManageEntries();

        $this->validate([
            'formOutputId' => 'required|integer',
            'formPicId' => 'required|integer|exists:employees,id',
            'formRoDeadline' => 'nullable|date',
        ]);

        if ($this->formIndicatorId !== null) {
            $validOutput = PerformanceOutput::query()
                ->whereKey($this->formOutputId)
                ->where('performance_indicator_id', $this->formIndicatorId)
                ->exists();

            abort_unless($validOutput, 422, 'Rincian Output (RO) tidak sesuai dengan IKU yang dipilih.');
        }

        app(SavePerformancePeriodOutputAction::class)->execute([
            'year' => $this->year,
            'quarter' => $this->quarter,
            'team_leader_id' => $this->effectiveTeamLeaderId() ?? (int) auth()->user()->employee_id,
            'team_id' => auth()->user()->employee?->team_id,
            'performance_output_id' => (int) $this->formOutputId,
            'pic_id' => (int) $this->formPicId,
            'follow_up_deadline' => $this->formRoDeadline ?: null,
        ]);

        $this->closeRoForm();
        $this->dispatch('toast', message: 'PIC dan batas waktu RO berhasil disimpan.');
    }

    public function openItemForm(int $periodOutputId, string $type): void
    {
        $periodOutput = $this->findAccessiblePeriodOutput($periodOutputId);
        $this->ensureCanManageEntries($periodOutput);
        PerformanceOutputEntryType::assertValid($type);

        $this->resetItemForm();
        $this->itemPeriodOutputId = $periodOutputId;
        $this->itemType = $type;
        $this->showItemForm = true;
    }

    public function openEditItemForm(int $entryId): void
    {
        $entry = $this->findAccessibleOutputEntry($entryId);
        $this->ensureCanManageEntries($entry->periodOutput);

        $this->resetItemForm();
        $this->editingItemId = $entry->id;
        $this->itemPeriodOutputId = $entry->performance_period_output_id;
        $this->itemType = $entry->type;
        $this->formItemContent = $entry->content;
        $this->showItemForm = true;
    }

    public function closeItemForm(): void
    {
        $this->showItemForm = false;
        $this->resetItemForm();
    }

    public function saveItem(): void
    {
        $this->validate([
            'formItemContent' => 'required|string',
            'newItemEvidenceFiles' => 'array',
            'newItemEvidenceFiles.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        $periodOutput = $this->findAccessiblePeriodOutput((int) $this->itemPeriodOutputId);
        $this->ensureCanManageEntries($periodOutput);

        app(SavePerformanceOutputEntryAction::class)->execute(
            $periodOutput,
            $this->itemType,
            $this->formItemContent,
            $this->newItemEvidenceFiles,
            auth()->id(),
            $this->editingItemId,
        );

        $this->closeItemForm();
        $this->dispatch('toast', message: 'Isian kinerja berhasil disimpan.');
    }

    public function openItemDetail(int $entryId): void
    {
        $entry = $this->findAccessibleOutputEntry($entryId);
        $this->viewingItemId = $entry->id;
    }

    public function closeItemDetail(): void
    {
        $this->viewingItemId = null;
    }

    public function getViewingItemProperty(): ?PerformanceOutputEntry
    {
        if ($this->viewingItemId === null) {
            return null;
        }

        return PerformanceOutputEntry::with(['evidences.file', 'periodOutput.output.indicator.strategicTarget', 'periodOutput.pic'])
            ->find($this->viewingItemId);
    }

    public function deleteItem(int $entryId): void
    {
        $entry = $this->findAccessibleOutputEntry($entryId);
        $this->ensureCanManageEntries($entry->periodOutput);

        app(DeletePerformanceOutputEntryAction::class)->execute($entry);
        $this->dispatch('toast', message: 'Isian kinerja berhasil dihapus.');
    }

    public function deleteItemEvidence(int $evidenceId): void
    {
        $evidence = PerformanceOutputEntryEvidence::with(['entry.periodOutput.period', 'file'])->findOrFail($evidenceId);
        $this->ensurePeriodOutputAccess($evidence->entry?->periodOutput);
        $this->ensureCanManageEntries($evidence->entry?->periodOutput);

        if ($evidence->file) {
            Storage::disk($evidence->file->storage_disk)->delete($evidence->file->storage_path);
            $file = $evidence->file;
            $evidence->delete();
            $file->delete();

            return;
        }

        $evidence->delete();
    }

    public function exportOutputWord(int $periodOutputId, string $type): BinaryFileResponse
    {
        $this->ensurePeriodOutputAccess($this->findAccessiblePeriodOutput($periodOutputId));
        $this->authorizeExport();
        $path = app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $periodOutputId,
            'type' => $type,
        ]);

        return response()->download($path, basename($path))->deleteFileAfterSend(true);
    }

    /**
     * Ketua Tim/Admin berhak mengelola seluruh isian. PIC hanya berhak
     * mengelola isian pada RO yang ditugaskan kepadanya.
     */
    private function ensureCanManageEntries(?PerformancePeriodOutput $periodOutput = null): void
    {
        if (auth()->user()->hasPermissionTo('kinerja.manage_entries')) {
            return;
        }

        if ($periodOutput !== null && (int) $periodOutput->pic_id === (int) auth()->user()->employee_id) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk mengubah data kinerja.');
    }

    private function findAccessiblePeriodOutput(int $periodOutputId): PerformancePeriodOutput
    {
        $periodOutput = PerformancePeriodOutput::with('period')->findOrFail($periodOutputId);
        $this->ensurePeriodOutputAccess($periodOutput);

        return $periodOutput;
    }

    private function findAccessibleOutputEntry(int $entryId): PerformanceOutputEntry
    {
        $entry = PerformanceOutputEntry::with('periodOutput.period')->findOrFail($entryId);
        $this->ensurePeriodOutputAccess($entry->periodOutput);

        return $entry;
    }

    private function ensurePeriodOutputAccess(?PerformancePeriodOutput $periodOutput): void
    {
        if (! $periodOutput) {
            abort(403, 'Anda tidak memiliki akses ke data tersebut.');
        }

        if (auth()->user()->hasPermissionTo('kinerja.view_all')) {
            return;
        }

        $employeeId = (int) auth()->user()->employee_id;

        if ((int) $periodOutput->period?->team_leader_id === $employeeId) {
            return;
        }

        // PIC berhak mengisi isian pada RO yang ditugaskan kepadanya.
        if ((int) $periodOutput->pic_id === $employeeId) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke data tersebut.');
    }

    private function resetRoForm(): void
    {
        $this->editingPeriodOutputId = null;
        $this->formTargetId = null;
        $this->formIndicatorId = null;
        $this->formOutputId = null;
        $this->formPicId = null;
        $this->formRoDeadline = null;
    }

    private function resetItemForm(): void
    {
        $this->editingItemId = null;
        $this->itemPeriodOutputId = null;
        $this->itemType = PerformanceOutputEntry::TYPE_ACTIVITY;
        $this->formItemContent = '';
        $this->newItemEvidenceFiles = [];
    }

    public function render(): View
    {
        return view('livewire.portal.performance.performance-index')
            ->layout('components.layouts.portal', [
                'title' => 'Kinerja Pegawai',
                'subtitle' => 'Lembar Kerja Triwulanan',
            ]);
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
}
