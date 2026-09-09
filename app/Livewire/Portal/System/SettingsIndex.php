<?php

namespace App\Livewire\Portal\System;

use Illuminate\Support\Facades\DB;
use Livewire\Component;

class SettingsIndex extends Component
{
    public function render()
    {
        abort_unless(auth()->user()->hasAnyPermission(['system.manage_roles', 'system.manage_permissions', 'system.view_audit_log']), 403);

        $databaseDriver = DB::connection()->getDriverName();
        $databaseName = DB::connection()->getDatabaseName();
        $appVersion = config('app.name').' 1.0';
        $phpVersion = PHP_VERSION;
        $laravelVersion = app()->version();

        return view('livewire.portal.system.settings-index', [
            'databaseDriver' => $databaseDriver,
            'databaseName' => $databaseName,
            'appVersion' => $appVersion,
            'phpVersion' => $phpVersion,
            'laravelVersion' => $laravelVersion,
        ])->layout('components.layouts.portal', ['title' => 'Pengaturan Sistem']);
    }
}
