<?php

namespace App\Models;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Employee\Models\Employee;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'name',
        'username',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getFilamentName(): string
    {
        return $this->username ?? $this->email ?? 'Pengguna';
    }

    /**
     * Identifier autentikasi harus berupa primary key numerik.
     * Kolom `sessions.user_id` bertipe bigint, sehingga menyimpan username
     * sebagai identifier membuat penulisan sesi gagal dan pengguna langsung
     * dikembalikan ke halaman login setelah login berhasil.
     */
    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasRole(['Super Admin', 'Ketua Tim'])) {
            return true;
        }

        return $this->hasAnyPermission([
            'system.manage_users',
            'system.manage_roles',
            'system.manage_permissions',
            'system.view_audit_log',
            'pegawai.manage',
            'keuangan.manage',
            'bmn.manage',
            'arsip.manage',
            'kinerja.manage_master',
        ]);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
