<?php

namespace App\Livewire\Portal\Finance;

use App\Domain\Finance\Actions\ImportFaDetailAction;
use App\Domain\Finance\Exceptions\InvalidFaFileException;
use App\Domain\Finance\Models\BudgetFaImport;
use Illuminate\Support\Arr;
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

    public bool $isDraft = false;

    private const TOTALS_FIELDS = [
        'total_pagu', 'total_lock', 'total_realisasi_lalu', 'total_realisasi_ini',
        'total_realisasi', 'total_persentase', 'total_sisa',
    ];

    private const ROW_FIELDS = [
        'code', 'label', 'level', 'pagu_revisi', 'lock_pagu', 'realisasi_periode_lalu',
        'realisasi_periode_ini', 'realisasi_kumulatif', 'persentase', 'sisa', 'is_included', 'sort_order',
    ];

    public function mount(int $year): void
    {
        $this->year = $year;
        $this->refreshHistory();
    }

    // ponytail: nama method sengaja bukan "upload" — Livewire memakai nama itu untuk API unggah internalnya dan tabrakan membuat submit tidak terkirim.
    public function importFile(ImportFaDetailAction $action): void
    {
        $this->authorizeManage();
        $this->validate(['faUpload' => 'required|file|mimes:xlsx|max:20480']);

        try {
            $import = $action->handle($this->faUpload, $this->year, auth()->id());
        } catch (InvalidFaFileException $exception) {
            $this->addError('faUpload', $exception->getMessage());

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('faUpload', 'Berkas FA tidak dapat dibaca. Pastikan formatnya .xlsx dan sesuai template FA.');

            return;
        }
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
            $import->update(Arr::only($this->totals, self::TOTALS_FIELDS));
            $this->persistRows($import);
        });

        $this->loadImport($import->id);
        $this->dispatch('saved', 'Draf impor FA berhasil disimpan.');
    }

    public function publish(): void
    {
        $this->authorizeManage();
        $import = $this->draftImport();
        $this->validateRows();
        $this->validate(['totals.total_pagu' => 'required|numeric|min:0.01']);

        if (collect($this->rows)->where('is_included', true)->isEmpty()) {
            $this->addError('rows', 'Minimal satu baris harus diaktifkan sebelum terbit.');

            return;
        }

        DB::transaction(function () use ($import) {
            $import->update(Arr::only($this->totals, self::TOTALS_FIELDS));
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
            'sort_order' => (int) collect($this->rows)->max('sort_order') + 1,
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
        $this->isDraft = $import->status === BudgetFaImport::STATUS_DRAFT;
        $this->totals = $import->totals();
        $this->rows = $import->rows->map(fn ($row) => $row->toArray())->all();
    }

    /**
     * Jumlah baris yang dicentang Pakai; angka ini yang dipakai card dashboard.
     *
     * @return array{jumlah: int, pagu: float, realisasi: float, sisa: float, persentase: float}
     */
    public function getIncludedTotalsProperty(): array
    {
        $rows = collect($this->rows)->filter(fn ($row) => filter_var($row['is_included'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $pagu = (float) $rows->sum(fn ($row) => (float) ($row['pagu_revisi'] ?? 0));
        $realisasi = (float) $rows->sum(fn ($row) => (float) ($row['realisasi_kumulatif'] ?? 0));

        return [
            'jumlah' => $rows->count(),
            'pagu' => $pagu,
            'realisasi' => $realisasi,
            'sisa' => (float) $rows->sum(fn ($row) => (float) ($row['sisa'] ?? 0)),
            'persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 2) : 0.0,
        ];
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
        abort_unless($import->year === $this->year && $import->status === BudgetFaImport::STATUS_ARCHIVED, 403);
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
        $ids = [];

        foreach ($this->rows as $index => $row) {
            $attributes = Arr::only($row, self::ROW_FIELDS);

            if (! empty($row['id'])) {
                $model = $import->rows()->findOrFail($row['id']);
                $model->update($attributes);
            } else {
                $model = $import->rows()->create($attributes);
                $this->rows[$index]['id'] = $model->id;
            }

            $ids[] = $model->id;
        }

        if ($ids === []) {
            $import->rows()->delete();
        } else {
            $import->rows()->whereNotIn('id', $ids)->delete();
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
