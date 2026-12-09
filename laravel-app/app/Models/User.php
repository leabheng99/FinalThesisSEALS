<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'avatar', 'password', 'role_id', 'branch_id', 'teacher_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, Notifiable;

    public const STATUSES = ['ENABLED', 'DISABLED'];

    /** @var array<string>|null permission slugs, cached for the lifetime of this instance */
    private ?array $permissionSlugs = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role_id' => 'integer',
            'branch_id' => 'integer',
            'teacher_id' => 'integer',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function roleSlug(): ?string
    {
        $this->loadMissing('role');
        return $this->role?->slug;
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleSlug() === Permissions::SUPER_ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->roleSlug() === Permissions::TEACHER;
    }

    public function isEnabled(): bool
    {
        return $this->status === 'ENABLED';
    }

    /**
     * @return array<string>
     */
    public function permissionSlugs(): array
    {
        if ($this->permissionSlugs === null) {
            if ($this->isSuperAdmin()) {
                $this->permissionSlugs = array_keys(Permissions::ALL);
            } else {
                $this->loadMissing('role.permissions');
                $this->permissionSlugs = $this->role?->permissions->pluck('slug')->all() ?? [];
            }
        }
        return $this->permissionSlugs;
    }

    public function hasPermission(string $slug): bool
    {
        return $this->isSuperAdmin() || in_array($slug, $this->permissionSlugs(), true);
    }

    /**
     * The only branch this user may work with, or NULL when the user may work with every branch.
     */
    public function branchScope(): ?int
    {
        return $this->isSuperAdmin() ? null : $this->branch_id;
    }

    public function canAccessBranch(int|string|null $branchId): bool
    {
        $scope = $this->branchScope();
        return $scope === null || ($branchId !== null && $scope === (int) $branchId);
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (!$keyword) {
            return;
        }
        $query->where(function ($query) use ($keyword) {
            $query->where('name', 'like', "%{$keyword}%")
                ->orWhere('username', 'like', "%{$keyword}%");
        });
    }
}
