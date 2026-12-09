<?php

namespace Tests\Feature;

use App\Domain\Finance\Models\BudgetAccount;
use App\Domain\Finance\Models\BudgetActivity;
use App\Domain\Finance\Models\BudgetAllocation;
use App\Domain\Finance\Models\BudgetProgram;
use App\Domain\Finance\Models\BudgetRealization;
use App\Domain\Finance\Models\BudgetRevision;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Finance\Services\BudgetSummaryService;
use App\Livewire\Portal\Finance\FinanceDashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createBudgetDataset(): BudgetYear
    {
        $year = BudgetYear::create([
            'year' => 2026,
            'initial_ceiling' => 100_000_000,
            'notes' => 'Pagu awal 2026',
        ]);

        $program = BudgetProgram::create([
            'year' => 2026,
            'code' => 'PRG-01',
            'name' => 'Program Statistik',
            'is_active' => true,
        ]);

        $activity = BudgetActivity::create([
            'budget_program_id' => $program->id,
            'code' => 'KGT-01',
            'name' => 'Kegiatan Pengumpulan Data',
            'is_active' => true,
        ]);

        $account = BudgetAccount::create([
            'code' => 'AKN-51',
            'name' => 'Belanja Barang',
            'is_active' => true,
        ]);

        BudgetAllocation::create([
            'budget_year_id' => $year->id,
            'budget_activity_id' => $activity->id,
            'budget_account_id' => $account->id,
            'amount' => 80_000_000,
            'effective_date' => now()->toDateString(),
        ]);

        BudgetAllocation::create([
            'budget_year_id' => $year->id,
            'budget_activity_id' => $activity->id,
            'budget_account_id' => null,
            'amount' => 20_000_000,
            'effective_date' => now()->toDateString(),
        ]);

        BudgetRevision::create([
            'budget_year_id' => $year->id,
            'revision_number' => 1,
            'revision_date' => now()->addDay()->toDateString(),
            'title' => 'Revisi pertama',
            'description' => null,
            'amount_before' => 0,
            'amount_change' => 10_000_000,
            'amount_after' => 10_000_000,
            'created_by' => User::factory()->create(['username' => 'rev_admin'])->id,
        ]);

        BudgetRealization::create([
            'budget_year_id' => $year->id,
            'budget_activity_id' => $activity->id,
            'budget_account_id' => $account->id,
            'realization_date' => now()->toDateString(),
            'amount' => 50_000_000,
            'source' => 'SPJ Bulanan',
            'notes' => null,
            'created_by' => User::factory()->create(['username' => 'real_admin'])->id,
        ]);

        return $year;
    }

    public function test_budget_summary_calculation_is_accurate(): void
    {
        $this->createBudgetDataset();

        $summary = (new BudgetSummaryService)->getSummaryForYear(2026);

        $this->assertSame(100_000_000.0, $summary['initial_ceiling']);
        $this->assertSame(110_000_000.0, $summary['current_ceiling']);
        $this->assertSame(50_000_000.0, $summary['total_realizations']);
        $this->assertSame(60_000_000.0, $summary['remaining_budget']);
        $this->assertSame(45.45, $summary['realization_percentage']);
        $this->assertCount(1, $summary['activity_breakdown']);
        $this->assertCount(2, $summary['account_breakdown']);
    }

    public function test_unauthenticated_user_is_redirected_from_finance_route(): void
    {
        $this->get(route('finance.dashboard'))->assertRedirect();
    }

    public function test_user_without_view_permission_is_forbidden_on_finance_route(): void
    {
        $this->createBudgetDataset();
        $user = User::factory()->create(['username' => 'guest_user']);

        $this->actingAs($user)
            ->get(route('finance.dashboard'))
            ->assertForbidden();
    }

    public function test_user_with_view_permission_can_access_finance_route(): void
    {
        $this->createBudgetDataset();
        $user = User::factory()->create(['username' => 'viewer_user']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.view', 'web');
        $user->givePermissionTo('keuangan.view');

        $this->actingAs($user)
            ->get(route('finance.dashboard'))
            ->assertOk();
    }

    public function test_dashboard_tidak_menampilkan_tombol_tambah_revisi_dan_realisasi(): void
    {
        $this->createBudgetDataset();
        $admin = User::factory()->create(['username' => 'finance_admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.view', 'web');
        Permission::findOrCreate('keuangan.manage', 'web');
        $admin->givePermissionTo(['keuangan.view', 'keuangan.manage']);

        Livewire::actingAs($admin)
            ->test(FinanceDashboard::class)
            ->assertDontSee('Tambah Revisi')
            ->assertDontSee('Tambah Realisasi');
    }

    public function test_user_without_permission_cannot_submit_revision(): void
    {
        $year = $this->createBudgetDataset();
        $user = User::factory()->create(['username' => 'only_viewer']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.view', 'web');
        $user->givePermissionTo('keuangan.view');

        $this->actingAs($user);

        Livewire::test(FinanceDashboard::class)
            ->call('submitRevision')
            ->assertForbidden();
    }

    public function test_user_with_manage_permission_can_submit_revision_and_persist(): void
    {
        $year = $this->createBudgetDataset();
        $admin = User::factory()->create(['username' => 'finance_admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.manage', 'web');
        $admin->givePermissionTo('keuangan.manage');

        $this->actingAs($admin);

        $activity = BudgetActivity::first();

        Livewire::test(FinanceDashboard::class)
            ->set('revisionActivityId', (string) $activity->id)
            ->set('revisionDate', now()->addDays(2)->toDateString())
            ->set('revisionTitle', 'Revisi Tambahan Anggaran')
            ->set('revisionAmount', '5000000')
            ->call('submitRevision')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('budget_revisions', [
            'budget_year_id' => $year->id,
            'title' => 'Revisi Tambahan Anggaran',
            'amount_change' => 5_000_000,
        ]);

        $summary = (new BudgetSummaryService)->getSummaryForYear(2026);
        $this->assertSame(115_000_000.0, $summary['current_ceiling']);
    }

    public function test_user_with_manage_permission_can_submit_realization_and_persist(): void
    {
        $year = $this->createBudgetDataset();
        $admin = User::factory()->create(['username' => 'finance_admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.manage', 'web');
        $admin->givePermissionTo('keuangan.manage');

        $this->actingAs($admin);

        $activity = BudgetActivity::first();
        $account = BudgetAccount::first();

        Livewire::test(FinanceDashboard::class)
            ->set('realizationActivityId', (string) $activity->id)
            ->set('realizationAccountId', (string) $account->id)
            ->set('realizationDate', now()->addDays(3)->toDateString())
            ->set('realizationSource', 'Nota Pembelian')
            ->set('realizationAmount', '25000000')
            ->call('submitRealization')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('budget_realizations', [
            'budget_year_id' => $year->id,
            'budget_activity_id' => $activity->id,
            'budget_account_id' => $account->id,
            'amount' => 25_000_000,
            'source' => 'Nota Pembelian',
        ]);

        $summary = (new BudgetSummaryService)->getSummaryForYear(2026);
        $this->assertSame(75_000_000.0, $summary['total_realizations']);
        $this->assertSame(35_000_000.0, $summary['remaining_budget']);
    }

    public function test_revision_can_be_saved_with_document(): void
    {
        $this->createBudgetDataset();
        Storage::fake('local');

        $admin = User::factory()->create(['username' => 'finance_admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('keuangan.manage', 'web');
        $admin->givePermissionTo('keuangan.manage');

        $activity = BudgetActivity::first();

        Livewire::actingAs($admin)->test(FinanceDashboard::class)
            ->call('openRevisionModal')
            ->set('revisionActivityId', (string) $activity->id)
            ->set('revisionDate', now()->addDays(2)->toDateString())
            ->set('revisionTitle', 'Revisi Anggaran TW IV')
            ->set('revisionAmount', '1000000')
            ->set('revisionDocument', UploadedFile::fake()->create('revisi.pdf', 200, 'application/pdf'))
            ->call('submitRevision')
            ->assertHasNoErrors();

        $revision = BudgetRevision::where('title', 'Revisi Anggaran TW IV')->firstOrFail();

        $this->assertNotNull($revision->document_file_id);
        Storage::disk('local')->assertExists($revision->documentFile->storage_path);
    }
}
