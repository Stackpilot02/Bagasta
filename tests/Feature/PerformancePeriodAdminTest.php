<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Filament\Resources\PerformancePeriodResource;
use App\Filament\Resources\PerformancePeriodResource\Pages\CreatePerformancePeriod;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PerformancePeriodAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_resource_exists_in_filament(): void
    {
        $this->assertTrue(class_exists(PerformancePeriodResource::class));
    }

    public function test_master_manager_can_create_period_with_team_leader(): void
    {
        $this->seed(RbacSeeder::class);

        $leader = Employee::create([
            'nip' => '198501012010011001',
            'name' => 'Ketua Tim Kinerja',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $user = $this->makeUser($leader, 'admin-periode', 'Super Admin');

        $this->actingAs($user);

        Livewire::test(CreatePerformancePeriod::class)
            ->fillForm([
                'year' => 2026,
                'quarter' => 4,
                'team_leader_id' => $leader->id,
                'team_id' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $period = PerformancePeriod::query()->firstOrFail();

        $this->assertSame(2026, $period->year);
        $this->assertSame(4, $period->quarter);
        $this->assertSame($leader->id, $period->team_leader_id);
    }

    public function test_duplicate_period_is_rejected(): void
    {
        $this->seed(RbacSeeder::class);

        $leader = Employee::create([
            'nip' => '198501012010011001',
            'name' => 'Ketua Tim Kinerja',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $user = $this->makeUser($leader, 'admin-periode', 'Super Admin');

        PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $leader->id,
        ]);

        $this->actingAs($user);

        Livewire::test(CreatePerformancePeriod::class)
            ->fillForm([
                'year' => 2026,
                'quarter' => 4,
                'team_leader_id' => $leader->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['team_leader_id' => 'unique']);

        $this->assertDatabaseCount('performance_periods', 1);
    }

    public function test_team_leader_cannot_open_period_admin_page(): void
    {
        $this->seed(RbacSeeder::class);

        $leader = Employee::create([
            'nip' => '198501012010011001',
            'name' => 'Ketua Tim Kinerja',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $user = $this->makeUser($leader, 'ketua-tim-periode', 'Ketua Tim');

        $this->actingAs($user)
            ->get('/admin/performance-periods')
            ->assertForbidden();
    }

    private function makeUser(Employee $employee, string $username, string $role): User
    {
        $user = User::unguarded(fn () => User::create([
            'name' => $employee->name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $employee->id,
            'is_active' => true,
        ]));

        $user->assignRole($role);

        return $user;
    }
}
