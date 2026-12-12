<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceOutputAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_ro_resource_exists_in_filament(): void
    {
        $this->assertTrue(class_exists(\App\Filament\Resources\PerformanceOutputResource::class));
    }

    public function test_master_ro_can_be_created_by_master_manager(): void
    {
        $this->seed(RbacSeeder::class);
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Admin Kinerja',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $user = User::unguarded(fn () => User::create([
            'name' => 'Admin Kinerja',
            'username' => 'admin-kinerja',
            'email' => 'admin-kinerja@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $employee->id,
            'is_active' => true,
        ]));
        $user->assignRole('Super Admin');

        $target = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Sasaran',
            'is_active' => true,
        ]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator',
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $this->assertTrue($user->can('kinerja.manage_master'));

        PerformanceOutput::create([
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
            'name' => 'Rincian Output Satu',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('performance_outputs', [
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
        ]);
    }

    public function test_non_master_manager_cannot_use_master_permission(): void
    {
        $this->seed(RbacSeeder::class);
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Ketua Tim',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $user = User::unguarded(fn () => User::create([
            'name' => 'Ketua Tim',
            'username' => 'ketua-tim',
            'email' => 'ketua@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $employee->id,
            'is_active' => true,
        ]));
        $user->assignRole('Ketua Tim');

        $this->assertFalse($user->can('kinerja.manage_master'));
    }
}
