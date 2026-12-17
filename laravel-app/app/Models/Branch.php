<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['branch_code', 'branch_name', 'manager_name', 'phone', 'email', 'address', 'city', 'description', 'status'])]
class Branch extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive'];

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /** Students who registered at this branch */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Classroom statistics (total, available, total capacity) computed in SQL — no N+1 queries.
     */
    protected function scopeWithClassroomStats(Builder $query): void
    {
        $query->withCount([
            'classrooms',
            'classrooms as available_classrooms_count' => fn ($q) => $q->where('status', 'available'),
            'students',
            'classes as open_classes_count' => fn ($q) => $q->where('status', 'open'),
        ])->withSum('classrooms', 'capacity');
    }

    /** Branch-limited users only see their own branch. */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->where('branches.id', $scope);
        }
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (!$keyword) {
            return;
        }
        $query->where(function ($query) use ($keyword) {
            $query->where('branch_code', 'like', "%{$keyword}%")
                ->orWhere('branch_name', 'like', "%{$keyword}%")
                ->orWhere('manager_name', 'like', "%{$keyword}%")
                ->orWhere('phone', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%")
                ->orWhere('city', 'like', "%{$keyword}%");
        });
    }
}
