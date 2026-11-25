<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['teacher_code', 'full_name', 'gender', 'phone', 'email', 'address', 'note', 'status'])]
class Teacher extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive'];
    public const GENDERS = ['male', 'female'];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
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
            $query->where('teacher_code', 'like', "%{$keyword}%")
                ->orWhere('full_name', 'like', "%{$keyword}%")
                ->orWhere('phone', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%");
        });
    }
}
