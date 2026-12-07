<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Role::findOrCreate('Super Admin', 'web');
    }

    public function test_admin_bisa_membuat_pengguna_baru_dari_panel(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Pengguna Baru',
                'username' => 'pengguna-baru',
                'email' => 'pengguna.baru@example.test',
                'password' => 'Rahasia123!',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'pengguna-baru',
            'name' => 'Pengguna Baru',
            'is_active' => true,
        ]);

        $user = User::query()->where('username', 'pengguna-baru')->firstOrFail();
        $this->assertTrue(Hash::check('Rahasia123!', $user->password));
    }

    public function test_nama_pengguna_terisi_otomatis_dari_pegawai_yang_ditautkan(): void
    {
        $this->actingAs($this->admin());

        $employee = Employee::query()->create([
            'nip' => '199001012020011001',
            'name' => 'Indah Purnama',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        Livewire::test(CreateUser::class)
            ->fillForm(['employee_id' => $employee->id])
            ->assertFormSet(['name' => 'Indah Purnama']);
    }

    private function admin(): User
    {
        $admin = User::query()->create([
            'name' => 'Admin Uji',
            'username' => 'admin-uji',
            'email' => 'admin.uji@example.test',
            'password' => 'Rahasia123!',
            'is_active' => true,
        ]);

        $admin->assignRole('Super Admin');

        return $admin;
    }
}
