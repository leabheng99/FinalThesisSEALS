<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_id', 'class_id', 'enrollment_date', 'start_date', 'end_date', 'quantity', 'unit_price', 'subtotal',
    'discount_type', 'discount_value', 'discount_amount', 'total_fee', 'amount_paid', 'balance', 'payment_status',
    'status', 'capacity_override', 'cross_branch', 'override_reason', 'note', 'enrolled_by',
])]
class Enrollment extends Model
{
    use Auditable;

    public const STATUSES = ['active', 'completed', 'withdrawn', 'cancelled'];
    public const PAYMENT_STATUSES = ['unpaid', 'partial', 'paid', 'refunded'];
    public const DISCOUNT_TYPES = ['none', 'percent', 'amount'];

    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'class_id' => 'integer',
            'quantity' => 'integer',
            'enrollment_date' => 'date:Y-m-d',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_fee' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance' => 'decimal:2',
            'capacity_override' => 'boolean',
            'cross_branch' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function enrolledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Branch scope goes through the class (an enrollment has no branch column of its own). */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        $scope = $user->branchScope();
        $teacher = $user->isTeacher();
        if ($scope !== null || $teacher) {
            $query->whereHas('schoolClass', fn ($c) => $c->visibleTo($user));
        }
    }
}
