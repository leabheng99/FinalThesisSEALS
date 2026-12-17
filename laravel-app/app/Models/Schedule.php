<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A weekly teaching session: course + teacher + classroom + weekdays + time range.
 */
#[Fillable(['course_id', 'teacher_id', 'classroom_id', 'days', 'start_time', 'end_time', 'note', 'status'])]
class Schedule extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive'];

    /** ISO weekday numbers => short labels */
    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'teacher_id' => 'integer',
            'classroom_id' => 'integer',
            'days' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Always store days sorted, unique, as integers.
     */
    protected function days(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                $days = array_values(array_unique(array_map('intval', (array) $value)));
                sort($days);
                return json_encode($days);
            },
        );
    }

    /**
     * Normalise "17:30" / "17:30:00" to "HH:MM".
     */
    public static function hm(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }

    /**
     * Human-readable days, e.g. "Mon–Fri" or "Mon, Wed, Fri".
     */
    public static function daysLabel(array $days): string
    {
        sort($days);
        $count = count($days);
        if ($count >= 3 && $days[$count - 1] - $days[0] === $count - 1) {
            return self::DAYS[$days[0]] . '–' . self::DAYS[$days[$count - 1]];
        }
        return implode(', ', array_map(fn ($d) => self::DAYS[$d] ?? $d, $days));
    }

    /** A teaching session belongs to the branch of its classroom. */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->whereHas('classroom', fn ($c) => $c->where('classrooms.branch_id', $scope));
        }
    }

    protected function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /**
     * Sessions whose time range overlaps [start, end) on any day (day overlap is checked in PHP).
     */
    protected function scopeOverlappingTime(Builder $query, string $start, string $end): void
    {
        $query->where('start_time', '<', $end)->where('end_time', '>', $start);
    }

    /**
     * Filter to sessions running on a given ISO weekday.
     */
    protected function scopeOnDay(Builder $query, int $day): void
    {
        $query->whereJsonContains('days', $day);
    }
}
