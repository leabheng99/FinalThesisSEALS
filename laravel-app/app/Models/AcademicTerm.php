<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['term_code', 'term_name', 'start_date', 'end_date', 'status'])]
class AcademicTerm extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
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
        if ($keyword) {
            $query->where(fn ($q) => $q->where('term_code', 'like', "%{$keyword}%")->orWhere('term_name', 'like', "%{$keyword}%"));
        }
    }
}
