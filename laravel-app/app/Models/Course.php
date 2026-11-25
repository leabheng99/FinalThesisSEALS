<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_code', 'course_name', 'category', 'description', 'duration_months', 'fee', 'status'])]
class Course extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive'];
    public const CATEGORIES = ['language', 'computer', 'other'];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'fee' => 'decimal:2',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(CourseLevel::class)->orderBy('sort_order')->orderBy('id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (!$keyword) {
            return;
        }
        $query->where(function ($query) use ($keyword) {
            $query->where('course_code', 'like', "%{$keyword}%")
                ->orWhere('course_name', 'like', "%{$keyword}%");
        });
    }
}
