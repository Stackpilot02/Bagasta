<?php

namespace App\Livewire\Portal\Finance;

use App\Domain\Finance\Models\BudgetAccount;
use App\Domain\Finance\Models\BudgetActivity;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetRealization;
use App\Domain\Finance\Models\BudgetRevision;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Finance\Services\BudgetSummaryService;
use App\Domain\Finance\Services\FaSummaryService;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class FinanceDashboard extends Component
{
    use WithFileUploads;

    public int $selectedYear;

    public ?array $summary = null;

    public ?array $faChart = null;

    public ?string $faPeriodLabel = null;

    // State lama tab Keuangan; view kini hanya merender Impor FA, properti dipertahankan agar data/sesi lama tidak error.
    public int $activeTab = 1;

    public bool $showRevisionModal = false;

    public bool $showRealizationModal = false;

    #[Rule('required|integer|min:1')]
    public string $revisionActivityId = '';

    #[Rule('nullable|integer|exists:budget_accounts,id')]
    public string $revisionAccountId = '';

    #[Rule('required|date|after_or_equal:today')]
    public string $revisionDate = '';

    #[Rule('required|string|max:255')]
    public string $revisionTitle = '';

    #[Rule('nullable|string|max:1000')]
    public string $revisionDescription = '';

    #[Rule('required|numeric|min:0.01')]
    public string $revisionAmount = '';

    #[Rule('nullable|url:http,https|max:500')]
    public ?string $revisionExternalUrl = null;

    public $revisionDocument;

    #[Rule('required|integer|exists:budget_activities,id')]
    public string $realizationActivityId = '';

    #[Rule('nullable|integer|exists:budget_accounts,id')]
    public string $realizationAccountId = '';

    #[Rule('required|date|after_or_equal:today')]
    public string $realizationDate = '';

    #[Rule('required|string|max:100')]
    public string $realizationSource = '';

    #[Rule('nullable|string|max:1000')]
    public string $realizationNotes = '';

    #[Rule('required|numeric|min:0.01')]
    public string $realizationAmount = '';

    public array $years = [];

    public array $activities = [];

    public array $accounts = [];

    public function boot(): void
    {
        $this->selectedYear = (int) now()->timezone('Asia/Jakarta')->format('Y');
    }

    public function mount(): void
    {
        $this->loadMeta();
        $this->loadSummary();
    }

    public function updatedSelectedYear(): void
    {
        $this->loadSummary();
    }

    public function refreshSummary(): void
    {
        $this->loadSummary();
    }

    public function openRevisionModal(): void
    {
        $this->showRevisionModal = true;
    }

    public function openRealizationModal(): void
    {
        $this->showRealizationModal = true;
    }

    public function submitRevision(BudgetSummaryService $service): void
    {
        $this->authorizeManage();

        $this->validate([
            'revisionActivityId' => 'required|integer|exists:budget_activities,id',
            'revisionAccountId' => 'nullable|integer|exists:budget_accounts,id',
            'revisionDate' => 'required|date|after_or_equal:today',
            'revisionTitle' => 'required|string|max:255',
            'revisionDescription' => 'nullable|string|max:1000',
            'revisionAmount' => 'required|numeric|min:0.01',
            'revisionExternalUrl' => 'nullable|url:http,https|max:500',
            'revisionDocument' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        $user = $this->resolveUser();
        $budgetYear = BudgetYear::where('year', $this->selectedYear)->firstOrFail();

        $documentFileId = null;

        if ($this->revisionDocument) {
            $documentFileId = app(StoreFile::class)->handle(
                $this->revisionDocument,
                'budget-revisions',
                'keuangan',
                FileSource::labelFor('keuangan', 'Revisi Anggaran'),
                $this->revisionExternalUrl ?: null,
                $user->getKey(),
            )->id;
        }

        $amountChange = round((float) $this->revisionAmount, 2);
        $amountBefore = $budgetYear->revisions()->sum('amount_change');
        $amountAfter = round((float) $amountBefore + $amountChange, 2);

        BudgetRevision::create([
            'budget_year_id' => $budgetYear->id,
            'revision_number' => ($budgetYear->revisions()->max('revision_number') ?? 0) + 1,
            'revision_date' => $this->revisionDate,
            'title' => $this->revisionTitle,
            'description' => $this->revisionDescription ?: null,
            'amount_before' => $amountBefore,
            'amount_change' => $amountChange,
            'amount_after' => $amountAfter,
            'document_file_id' => $documentFileId,
            'created_by' => $user->id,
        ]);

        $this->reset([
            'revisionActivityId',
            'revisionAccountId',
            'revisionDate',
            'revisionTitle',
            'revisionDescription',
            'revisionAmount',
            'revisionExternalUrl',
            'revisionDocument',
        ]);

        $this->showRevisionModal = false;
        $this->loadSummary();
        $this->dispatch('saved', 'Revisi anggaran berhasil disimpan.');
    }

    public function submitRealization(BudgetSummaryService $service): void
    {
        $this->authorizeManage();

        $this->validate([
            'realizationActivityId' => 'required|integer|exists:budget_activities,id',
            'realizationAccountId' => 'nullable|integer|exists:budget_accounts,id',
            'realizationDate' => 'required|date|after_or_equal:today',
            'realizationSource' => 'required|string|max:100',
            'realizationNotes' => 'nullable|string|max:1000',
            'realizationAmount' => 'required|numeric|min:0.01',
        ]);

        $user = $this->resolveUser();
        $budgetYear = BudgetYear::where('year', $this->selectedYear)->firstOrFail();

        BudgetRealization::create([
            'budget_year_id' => $budgetYear->id,
            'budget_activity_id' => (int) $this->realizationActivityId,
            'budget_account_id' => $this->realizationAccountId ? (int) $this->realizationAccountId : null,
            'realization_date' => $this->realizationDate,
            'amount' => round((float) $this->realizationAmount, 2),
            'source' => $this->realizationSource,
            'notes' => $this->realizationNotes ?: null,
            'created_by' => $user->id,
        ]);

        $this->reset([
            'realizationActivityId',
            'realizationAccountId',
            'realizationDate',
            'realizationSource',
            'realizationNotes',
            'realizationAmount',
        ]);

        $this->showRealizationModal = false;
        $this->loadSummary();
        $this->dispatch('saved', 'Realisasi anggaran berhasil disimpan.');
    }

    public function render()
    {
        return view('livewire.portal.finance.finance-dashboard')->layout('components.layouts.portal', [
            'title' => 'Keuangan - Transparansi Anggaran',
        ]);
    }

    private function loadMeta(): void
    {
        $this->years = BudgetYear::orderByDesc('year')->pluck('year', 'year')->map(fn ($y) => (int) $y)->all();
        $this->activities = BudgetActivity::query()
            ->select('id', 'code', 'name')
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->all();
        $this->accounts = BudgetAccount::query()
            ->select('id', 'code', 'name')
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->all();
    }

    private function loadSummary(): void
    {
        $this->summary = (new BudgetSummaryService)->getSummaryForYear($this->selectedYear);
        $this->faChart = null;
        $this->faPeriodLabel = null;

        $import = BudgetFaImport::activeForYear($this->selectedYear);
        if ($import) {
            $import->load('rows');
            $faService = app(FaSummaryService::class);
            $this->summary = $faService->applyToSummary($this->summary, $import);
            $this->faChart = $faService->chartData($import);
            $this->faPeriodLabel = $import->period_label;
        }
    }

    private function authorizeManage(): void
    {
        $user = $this->resolveUser();

        abort_unless($user && $user->hasAnyPermission(['keuangan.manage', 'system.manage_users']), 403);
    }

    private function resolveUser(): ?User
    {
        if (method_exists($this, 'getUser') && is_callable([$this, 'getUser'])) {
            return $this->getUser();
        }

        if (auth()->check()) {
            return auth()->user();
        }

        return null;
    }
}
