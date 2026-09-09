<?php

namespace App\Livewire\Portal\Audit;

use App\Domain\Audit\Models\AuditLog;
use Livewire\Component;

class AuditLogIndex extends Component
{
    public function render()
    {
        abort_unless(auth()->user()->can('system.view_audit_log'), 403);

        return view('livewire.portal.audit.audit-log-index', [
            'logs' => AuditLog::query()->with('user')->latest()->limit(100)->get(),
        ])->layout('components.layouts.portal', ['title' => 'Audit Log']);
    }
}
