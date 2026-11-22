<?php

namespace Tests\Feature;

use App\Domain\Agenda\Models\AgendaEvent;
use App\Domain\Announcement\Models\Announcement;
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
            ->assertSee('Dashboard Eksekutif')
            ->assertSee('bps-tricolor-bar')
            ->assertSee('bg-bps-blue-600')
            ->assertSee('bg-bps-green-600')
            ->assertSee('bg-bps-orange-500');
    }

    public function test_dashboard_shows_greeting_name_of_employee(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        $employee = Employee::create([
            'nip' => '199001012020011002',
            'name' => 'Budi Santoso',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_dashboard_lists_today_agenda_and_announcements(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        AgendaEvent::create([
            'title' => 'Rapat Hari Ini',
            'starts_at' => now(),
            'category' => 'Rapat',
            'created_by' => $user->id,
        ]);
        Announcement::create([
            'title' => 'Pengumuman Baru',
            'body' => 'Isi pengumuman',
            'priority' => 'normal',
            'publish_at' => now(),
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Rapat Hari Ini')
            ->assertSee('Pengumuman Baru');
    }

    public function test_dashboard_shows_employee_composition(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        Employee::create(['nip' => '199001012020011001', 'name' => 'PNS One', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011002', 'name' => 'PNS Two', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011003', 'name' => 'PPPK One', 'employment_status' => 'PPPK', 'is_active' => true]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertViewHas('employeeComposition', fn ($c) => $c['PNS'] === 2 && $c['PPPK'] === 1);
    }
}
