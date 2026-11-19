<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardExecutiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_executive_metrics_and_budget_summary(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertViewHas('metrics', fn ($m) => $m['employees_active'] === 1)
            ->assertViewHas('budgetSummary', fn ($b) => $b['current_ceiling'] === 0.0)
            ->assertSee('Dashboard Eksekutif');
    }
}
