<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['branch_id', 'classroom_code', 'classroom_name', 'building', 'floor', 'capacity', 'description', 'status'])]
class Classroom extends Model
{
    use Auditable;

    public const STATUSES = ['available', 'occupied', 'maintenance', 'inactive'];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /** Classes held in this room over time */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /**
     * Current occupancy: the largest number of active students in any open class using this room.
     * (Several classes share a room at different times, so the counts are not added together.)
     */
    public function currentOccupancy(): int
    {
        return (int) SchoolClass::query()
            ->where('classroom_id', $this->id)
            ->where('status', 'open')
            ->withCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'active')])
            ->get(['id'])
            ->max('enrolled_count');
    }

    /**
     * A classroom can host teaching sessions unless it is inactive/under maintenance or its branch is inactive.
     */
    public function canHostSessions(): bool
    {
        return in_array($this->status, ['available', 'occupied'], true) && (bool) $this->branch?->isActive();
    }

    /**
     * Available only when the classroom status is "available" AND its branch is active.
     * Occupied, maintenance and inactive classrooms are never available.
     */
    protected function isAvailable(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === 'available' && (bool) $this->branch?->isActive(),
        );
    }

    /** Branch-limited users only see the classrooms of their own branch. */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->where('classrooms.branch_id', $scope);
        }
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (!$keyword) {
            return;
        }
        $query->where(function ($query) use ($keyword) {
            $query->where('classroom_code', 'like', "%{$keyword}%")
                ->orWhere('classroom_name', 'like', "%{$keyword}%")
                ->orWhere('building', 'like', "%{$keyword}%")
                ->orWhere('floor', 'like', "%{$keyword}%");
        });
    }
}
