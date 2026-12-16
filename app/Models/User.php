<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasSystemScope;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'username', 'password', 'system_id', 'phone', 'employee_code', 'status', 'must_change_password', 'last_login_at', 'last_login_ip'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens, HasSystemScope;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'system_id',
        'phone',
        'employee_code',
        'status',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
        'revoked_permissions',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'revoked_permissions' => 'array',
        ];
    }

    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasMultiSystemAccess(): bool
    {
        return $this->hasRole('Owner') || $this->hasRole('Super Admin');
    }

    public function isSuperAdminOnlyModule(string $code): bool
    {
        $normalized = strtolower(trim($code));
        return str_starts_with($normalized, 'lock-in-period')
            || str_starts_with($normalized, 'lock_in_period')
            || str_starts_with($normalized, 'database-backup')
            || str_starts_with($normalized, 'database_backup');
    }

    /**
     * Check if user has permission for a specific sub-module action.
     * Actions: view, create, edit, delete, excel, pdf
     */
    public function hasModulePermission(string $subCode, string $action = 'view'): bool
    {
        $subCode = trim($subCode);
        $action = strtolower(trim($action));

        // Format: "{subCode}.{action}"
        $permKey = "{$subCode}.{$action}";

        // Per-user revoked permissions override both role and direct permissions
        $revoked = is_array($this->revoked_permissions) ? $this->revoked_permissions : [];
        if (in_array($permKey, $revoked, true)) {
            return false;
        }

        // Lock In Period and Database Backup are strictly Super Admin only (Owner has no access)
        if ($this->isSuperAdminOnlyModule($subCode)) {
            return $this->hasRole('Super Admin');
        }

        // 1. Owner and Super Admin roles have unrestricted access to all other modules unless explicitly revoked for this user
        if ($this->hasRole('Owner') || $this->hasRole('Super Admin')) {
            return true;
        }

        try {
            // Direct or role-based check via Spatie HasRoles trait
            if ($this->hasPermissionTo($permKey)) {
                return true;
            }

            // Fallback for export aliases
            if ($action === 'excel' || $action === 'pdf') {
                if ($this->hasPermissionTo("{$subCode}.export")) {
                    return true;
                }
            }

            // Fallback for general view access
            if ($action === 'view') {
                // If subCode itself is assigned as a standalone permission
                if ($this->hasPermissionTo($subCode)) {
                    return true;
                }
                if ($this->hasPermissionTo("{$subCode}.manage")) {
                    return true;
                }
                // If sub-module is a creation-oriented route (e.g. sales.create, ra-bills.create, dms.upload)
                if ($this->hasPermissionTo("{$subCode}.create")) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Permission does not exist in permissions table or Spatie exception
            return false;
        }

        return false;
    }

    /**
     * Check if user can view a given sub-module in the side menu or page.
     */
    public function canViewModule(string $subCode): bool
    {
        return $this->hasModulePermission($subCode, 'view');
    }

    /**
     * Check if user can view any sub-module in a list of sub-module codes.
     */
    public function canAccessAnySubModule(array $subCodes): bool
    {
        $revoked = is_array($this->revoked_permissions) ? $this->revoked_permissions : [];
        if (empty($revoked) && ($this->hasRole('Owner') || $this->hasRole('Super Admin'))) {
            return true;
        }

        foreach ($subCodes as $code) {
            if ($this->canViewModule((string) $code)) {
                return true;
            }
        }

        return false;
    }
}
