<?php

namespace App\Livewire\Portal\Finance;

use App\Domain\Finance\Actions\ImportFaDetailAction;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class FaImportManager extends Component
{
    use WithFileUploads;

    public int $year;

    public $faUpload;

    public array $rows = [];

    public array $totals = [];

    public ?int $currentImportId = null;

    public array $history = [];

    public ?string $selectedPeriodLabel = null;

    public function mount(int $year): void
    {
        $this->year = $year;
        $this->refreshHistory();
    }

    public function upload(ImportFaDetailAction $action): void
    {
        $this->authorizeManage();
        $this->validate(['faUpload' => 'required|file|mimes:xlsx,xls|max:20480']);

        $import = $action->handle($this->faUpload);
        $this->loadImport($import->id);
        $this->faUpload = null;
        $this->dispatch('saved', 'Berkas FA berhasil dibaca sebagai draf.');
    }

    public function saveDraft(): void
    {
        $this->authorizeManage();
        $import = $this->draftImport();
        $this->validateRows();

        DB::transaction(function () use ($import) {
            $import->update($this->totals);
            $this->persistRows($import);
        });

        $this->dispatch('saved', 'Draf impor FA berhasil disimpan.');
        $this->refreshHistory();
    }

    public function publish(): void
    {
        $this->authorizeManage();
        $this->validateRows();
        $this->validate(['totals.total_pagu' => 'required|numeric|min:0.01']);
        $import = $this->draftImport();

        DB::transaction(function () use ($import) {
            $import->update($this->totals);
            $this->persistRows($import);
            BudgetFaImport::query()
                ->where('year', $this->year)
                ->where('status', BudgetFaImport::STATUS_PUBLISHED)
                ->update(['status' => BudgetFaImport::STATUS_ARCHIVED]);
            $import->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()]);
        });

        $this->loadImport($import->id);
        $this->dispatch('saved', 'Impor FA berhasil diterbitkan.');
    }

    public function addRow(): void
    {
        $this->authorizeManage();
        $this->rows[] = [
            'id' => null, 'code' => '', 'label' => '', 'level' => 'kegiatan', 'pagu_revisi' => 0,
            'lock_pagu' => 0, 'realisasi_periode_lalu' => 0, 'realisasi_periode_ini' => 0,
            'realisasi_kumulatif' => 0, 'persentase' => 0, 'sisa' => 0, 'is_included' => true,
            'sort_order' => count($this->rows) + 1,
        ];
    }

    public function removeRow(int $index): void
    {
        $this->authorizeManage();
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function loadImport(int $importId): void
    {
        $import = BudgetFaImport::with('rows')->findOrFail($importId);
        abort_unless($import->year === $this->year, 404);
        $this->currentImportId = $import->id;
        $this->selectedPeriodLabel = $import->period_label;
        $this->totals = $import->totals();
        $this->rows = $import->rows->map(fn ($row) => $row->toArray())->all();
    }

    public function duplicate(int $importId): void
    {
        $this->authorizeManage();
        $source = BudgetFaImport::with('rows')->findOrFail($importId);
        abort_unless($source->year === $this->year, 404);
        $copy = DB::transaction(function () use ($source) {
            $copy = $source->replicate(['published_at', 'status', 'source_file_id']);
            $copy->status = BudgetFaImport::STATUS_DRAFT;
            $copy->version = ((int) BudgetFaImport::where('year', $source->year)->where('period_label', $source->period_label)->max('version')) + 1;
            $copy->source_file_id = $source->source_file_id;
            $copy->save();
            foreach ($source->rows as $row) {
                $copy->rows()->create($row->only([
                    'code', 'label', 'level', 'pagu_revisi', 'lock_pagu', 'realisasi_periode_lalu',
                    'realisasi_periode_ini', 'realisasi_kumulatif', 'persentase', 'sisa', 'is_included', 'sort_order',
                ]));
            }

            return $copy;
        });
        $this->loadImport($copy->id);
    }

    public function activate(int $importId): void
    {
        $this->authorizeManage();
        $import = BudgetFaImport::findOrFail($importId);
        abort_unless($import->year === $this->year, 404);
        DB::transaction(function () use ($import) {
            BudgetFaImport::where('year', $this->year)
                ->whereKeyNot($import->getKey())
                ->where('status', BudgetFaImport::STATUS_PUBLISHED)
                ->update(['status' => BudgetFaImport::STATUS_ARCHIVED]);
            $import->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()]);
        });
        $this->loadImport($import->id);
    }

    public function render()
    {
        $this->refreshHistory();

        return view('livewire.portal.finance.fa-import-manager');
    }

    private function draftImport(): BudgetFaImport
    {
        $import = BudgetFaImport::findOrFail($this->currentImportId);
        abort_unless($import->year === $this->year && $import->status === BudgetFaImport::STATUS_DRAFT, 403);

        return $import;
    }

    private function persistRows(BudgetFaImport $import): void
    {
        foreach ($this->rows as $row) {
            $attributes = collect($row)->except('id')->all();
            if (! empty($row['id'])) {
                $import->rows()->findOrFail($row['id'])->update($attributes);
            } else {
                $created = $import->rows()->create($attributes);
                $row['id'] = $created->id;
            }
        }
    }

    private function validateRows(): void
    {
        $this->validate([
            'totals.total_pagu' => 'required|numeric|min:0',
            'rows.*.code' => 'required|string|max:50',
            'rows.*.label' => 'required|string',
            'rows.*.pagu_revisi' => 'required|numeric|min:0',
            'rows.*.persentase' => 'required|numeric|min:0|max:100',
        ]);
    }

    private function refreshHistory(): void
    {
        $this->history = BudgetFaImport::query()->where('year', $this->year)->with('uploader')->latest('created_at')->get()->toArray();
    }

    private function authorizeManage(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyPermission(['keuangan.manage', 'system.manage_users']), 403);
    }
}
