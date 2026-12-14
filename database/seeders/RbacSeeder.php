<?php

namespace Database\Seeders;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Finance\Models\BudgetYear;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'pegawai.view',
            'pegawai.manage',
            'keuangan.view',
            'keuangan.manage',
            'kinerja.view_own',
            'kinerja.view_all',
            'kinerja.manage_master',
            'kinerja.manage_entries',
            'kinerja.export',
            'bmn.view',
            'bmn.manage',
            'perlengkapan.view',
            'perlengkapan.manage',
            'perencanaan_hukum.view',
            'perencanaan_hukum.manage',
            'persuratan.view',
            'persuratan.manage',
            'arsip.view',
            'arsip.upload',
            'arsip.delete',
            'arsip.manage',
            'dokumentasi.view',
            'dokumentasi.manage',
            'generator.use',
            'generator.manage',
            'agenda.view',
            'agenda.manage',
            'pengumuman.view',
            'pengumuman.manage',
            'helpdesk.view',
            'helpdesk.manage',
            'system.manage_users',
            'system.manage_roles',
            'system.manage_permissions',
            'system.view_audit_log',
            'file.download',
            'monitoring.view',
            'monitoring.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $pegawai = [
            'pegawai.view',
            'kinerja.view_own',
            'persuratan.view',
            'arsip.view',
            'arsip.upload',
            'dokumentasi.view',
            'generator.use',
            'agenda.view',
            'pengumuman.view',
            'helpdesk.view',
            'helpdesk.manage',
            'file.download',
        ];

        $rolePermissions = [
            'Pegawai' => $pegawai,
            'Ketua Tim' => array_values(array_unique([...$pegawai, 'kinerja.manage_entries', 'kinerja.export', 'monitoring.view', 'monitoring.manage'])),
            'Admin Kepegawaian' => array_values(array_unique([...$pegawai, 'pegawai.manage', 'monitoring.view', 'monitoring.manage'])),
            'Admin Keuangan' => array_values(array_unique([...$pegawai, 'keuangan.view', 'keuangan.manage'])),
            'Admin BMN' => array_values(array_unique([...$pegawai, 'bmn.view', 'bmn.manage'])),
            'Admin Perlengkapan/Rumah Tangga' => array_values(array_unique([...$pegawai, 'perlengkapan.view', 'perlengkapan.manage'])),
            'Admin Perencanaan & Hukum' => array_values(array_unique([...$pegawai, 'perencanaan_hukum.view', 'perencanaan_hukum.manage'])),
            'Admin Persuratan/Arsip' => array_values(array_unique([...$pegawai, 'persuratan.manage', 'arsip.delete', 'arsip.manage', 'generator.manage'])),
            'Admin Dokumentasi' => array_values(array_unique([...$pegawai, 'dokumentasi.manage', 'generator.manage'])),
            'Pimpinan' => [
                'pegawai.view',
                'keuangan.view',
                'kinerja.view_all',
                'bmn.view',
                'perlengkapan.view',
                'perencanaan_hukum.view',
                'persuratan.view',
                'arsip.view',
                'dokumentasi.view',
                'agenda.view',
                'pengumuman.view',
                'helpdesk.view',
                'system.view_audit_log',
                'generator.use',
                'file.download',
                'monitoring.view',
            ],
            'Super Admin' => $permissions,
        ];

        foreach ($rolePermissions as $roleName => $rolePermissionNames) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($rolePermissionNames);
        }

        $team = Team::query()->updateOrCreate(
            ['code' => 'DEFAULT'],
            ['name' => 'Tim Default', 'description' => 'Tim default pengembangan lokal', 'is_active' => true]
        );

        $employee = Employee::query()->updateOrCreate(
            ['nip' => '000000000000000000'],
            [
                'name' => 'Super Admin',
                'team_id' => $team->id,
                'email' => 'admin@bagasta.local',
                'employment_status' => 'Aktif',
                'is_active' => true,
            ]
        );

        User::unguarded(function () use ($employee): void {
            $user = User::query()->updateOrCreate(
                ['username' => 'superadmin'],
                [
                    'name' => 'Super Admin',
                    'employee_id' => $employee->id,
                    'email' => 'admin@bagasta.local',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );

            $user->assignRole('Super Admin');
        });

        BudgetYear::query()->updateOrCreate(
            ['year' => (int) now()->format('Y')],
            ['initial_ceiling' => 0]
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
