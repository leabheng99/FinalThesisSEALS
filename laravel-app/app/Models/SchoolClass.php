<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class: one group of students taking one course (optionally one level) in one branch during one
 * academic term, normally in one classroom with one teacher. ("Class" is a reserved word in PHP.)
 */
#[Fillable([
    'branch_id', 'course_id', 'course_level_id', 'academic_term_id', 'classroom_id', 'teacher_id',
    'class_code', 'class_name', 'capacity', 'fee', 'fee_unit', 'start_date', 'end_date',
    'days', 'start_time', 'end_time', 'note', 'status',
])]
class SchoolClass extends Model
{
    use Auditable;

    protected $table = 'classes';

    public const STATUSES = ['open', 'closed', 'completed', 'cancelled'];
    public const FEE_UNITS = ['course', 'month'];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'course_id' => 'integer',
            'course_level_id' => 'integer',
            'academic_term_id' => 'integer',
            'classroom_id' => 'integer',
            'teacher_id' => 'integer',
            'capacity' => 'integer',
            'fee' => 'decimal:2',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'days' => 'array',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(CourseLevel::class, 'course_level_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }

    /**
     * Seats actually available: the class capacity, but never more than the room holds.
     * Requires the classroom relation to be loaded when classroom_id is set.
     */
    public function effectiveCapacity(): int
    {
        $room = $this->classroom_id ? $this->classroom?->capacity : null;
        return $room ? min($this->capacity, $room) : $this->capacity;
    }

    public function activeEnrollmentCount(): int
    {
        return $this->enrollments()->where('status', 'active')->count();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Study time as printed on invoices, e.g. "17:30–19:30".
     */
    protected function studyTime(): Attribute
    {
        return Attribute::make(get: fn () => $this->start_time && $this->end_time
            ? substr($this->start_time, 0, 5) . '–' . substr($this->end_time, 0, 5)
            : null);
    }

    /**
     * Normalise days to sorted unique ISO weekday integers.
     */
    protected function days(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                if ($value === null || $value === []) {
                    return null;
                }
                $days = array_values(array_unique(array_map('intval', (array) $value)));
                sort($days);
                return json_encode($days);
            },
        );
    }

    /** Adds enrolled_count (active enrollments only). */
    protected function scopeWithEnrolledCount(Builder $query): void
    {
        $query->withCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'active')]);
    }

    /** Restrict to what a user may see: their branch, and for teachers only their own classes. */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->where('classes.branch_id', $scope);
        }
        if ($user->isTeacher()) {
            $query->where('classes.teacher_id', $user->teacher_id ?? 0);
        }
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if ($keyword) {
            $query->where(fn ($q) => $q->where('class_code', 'like', "%{$keyword}%")->orWhere('class_name', 'like', "%{$keyword}%"));
        }
    }
}
