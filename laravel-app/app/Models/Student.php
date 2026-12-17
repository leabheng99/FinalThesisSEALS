<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'student_code', 'branch_id', 'full_name', 'latin_name', 'gender', 'date_of_birth', 'phone', 'address',
    'guardian_name', 'guardian_relationship', 'guardian_phone', 'registration_date', 'status', 'note', 'created_by',
])]
class Student extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'inactive', 'graduated', 'dropped'];
    public const GENDERS = ['male', 'female'];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'date_of_birth' => 'date:Y-m-d',
            'registration_date' => 'date:Y-m-d',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Enrollment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Normalise a phone number: keep digits and a leading "+" only (e.g. "012 345-678" -> "012345678").
     */
    public static function normalisePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }
        $phone = trim($phone);
        $plus = str_starts_with($phone, '+') ? '+' : '';
        return $plus . preg_replace('/\D/', '', $phone);
    }

    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->where('students.branch_id', $scope);
        }
    }

    protected function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (!$keyword) {
            return;
        }
        $digits = preg_replace('/\D/', '', $keyword);
        $query->where(function ($q) use ($keyword, $digits) {
            $q->where('student_code', 'like', "%{$keyword}%")
                ->orWhere('full_name', 'like', "%{$keyword}%")
                ->orWhere('latin_name', 'like', "%{$keyword}%")
                ->orWhere('guardian_name', 'like', "%{$keyword}%");
            if (strlen($digits) >= 3) {
                $q->orWhere('phone', 'like', "%{$digits}%")->orWhere('guardian_phone', 'like', "%{$digits}%");
            }
        });
    }
}
