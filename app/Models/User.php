<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\RoleSlug;
use App\Models\Concerns\LogsRequestContext;
use Database\Factories\UserFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, LogsRequestContext, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_challenge_expires_at' => 'datetime',
            'two_factor_last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Single permission entry point used by middleware, menus, and Blade.
     *
     * @param  string|array<int, string>  $abilities
     * @param  array<int, mixed>  $arguments
     */
    public function can($abilities, $arguments = [])
    {
        if (is_string($abilities) && Permission::tryFrom($abilities) !== null) {
            return $this->hasPermission($abilities);
        }

        return parent::can($abilities, $arguments);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->role?->hasPermission($permission) ?? false;
    }

    /**
     * Mencabut sesi database milik pengguna ini, kecuali sesi yang sedang dipakai.
     */
    public function revokeOtherSessions(?string $exceptSessionId = null): void
    {
        DB::table('sessions')
            ->where('user_id', $this->id)
            ->when($exceptSessionId, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->slug === RoleSlug::SuperAdmin->value;
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $user): void {
            if ($user->isSuperAdmin() && ! static::otherSuperAdminsExist($user)) {
                throw new DomainException('Superadmin terakhir tidak dapat dihapus.');
            }
        });

        static::updating(function (self $user): void {
            $superAdminRoleId = static::superAdminRoleId();

            $wasSuperAdmin = (int) $user->getOriginal('role_id') === $superAdminRoleId;
            $willBeSuperAdmin = (int) $user->role_id === $superAdminRoleId;
            $deactivating = $user->isDirty('is_active') && ! $user->is_active;

            if (! $wasSuperAdmin) {
                return;
            }

            if (! $willBeSuperAdmin && ! static::otherSuperAdminsExist($user)) {
                throw new DomainException('Superadmin terakhir tidak dapat diturunkan.');
            }

            if ($deactivating && ! static::otherActiveSuperAdminsExist($user)) {
                throw new DomainException('Superadmin terakhir tidak dapat dinonaktifkan.');
            }
        });
    }

    protected static function superAdminRoleId(): int
    {
        return (int) Role::query()
            ->where('slug', RoleSlug::SuperAdmin->value)
            ->value('id');
    }

    protected static function otherSuperAdminsExist(User $user): bool
    {
        return static::query()
            ->whereKeyNot($user->getKey())
            ->where('role_id', static::superAdminRoleId())
            ->exists();
    }

    protected static function otherActiveSuperAdminsExist(User $user): bool
    {
        return static::query()
            ->whereKeyNot($user->getKey())
            ->where('role_id', static::superAdminRoleId())
            ->where('is_active', true)
            ->exists();
    }
}
