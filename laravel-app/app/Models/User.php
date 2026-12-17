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

    /** Branch scope of a branch-limited account that has no branch: matches nothing. */
    public const NO_BRANCH = -1;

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

    /** The Director has every permission and works with every branch. */
    public function isDirector(): bool
    {
        return $this->roleSlug() === Permissions::DIRECTOR;
    }

    /**
     * A branch-limited account that has no branch yet. It is refused at sign-in and on every request
     * (CheckEnabled) instead of silently seeing nothing, or worse, everything.
     */
    public function isMissingBranch(): bool
    {
        return !$this->isDirector() && !$this->branch_id;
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
            if ($this->isDirector()) {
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
        return $this->isDirector() || in_array($slug, $this->permissionSlugs(), true);
    }

    /**
     * The only branch this user may work with, or NULL when the user may work with every branch
     * (the Director only).
     *
     * A branch-limited user without a branch gets NO_BRANCH (-1): it matches no branch id, and it is
     * truthy, so filters written as ->when($scope, ...) still apply. A missing assignment must never
     * widen access.
     */
    public function branchScope(): ?int
    {
        if ($this->isDirector()) {
            return null;
        }
        return $this->branch_id ? (int) $this->branch_id : self::NO_BRANCH;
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
