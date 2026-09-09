<?php

namespace App\Livewire\Portal\System;

use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionIndex extends Component
{
    public function render()
    {
        abort_unless(auth()->user()->canAny(['system.manage_roles', 'system.manage_permissions', 'system.view_audit_log']), 403);

        $roles = Role::query()->with('permissions')->orderBy('name')->get();
        $permissions = Permission::query()->orderBy('name')->get();

        return view('livewire.portal.system.role-permission-index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ])->layout('components.layouts.portal', ['title' => 'Role & Hak Akses']);
    }
}
