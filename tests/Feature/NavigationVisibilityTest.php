<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_without_finance_permission_does_not_see_finance_menu(): void
    {
        $this->seed(RbacSeeder::class);

        $user = User::factory()->create(['username' => 'pegawai_biasa']);
        $user->assignRole('Pegawai');

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertDontSee(route('finance.dashboard'))
            ->assertDontSee(route('planning-legal.index'))
            ->assertSee(route('archive.index'));
    }

    public function test_pimpinan_sees_finance_and_planning_menu(): void
    {
        $this->seed(RbacSeeder::class);

        $user = User::factory()->create(['username' => 'pimpinan_bps']);
        $user->assignRole('Pimpinan');

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee(route('finance.dashboard'))
            ->assertSee(route('planning-legal.index'));
    }
}
