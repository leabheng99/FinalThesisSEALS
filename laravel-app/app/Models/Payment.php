<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * A money movement on an enrollment: a payment (instalment) or a refund.
 * Immutable once recorded — only the void fields may change, and rows are never deleted.
 */
#[Fillable([
    'enrollment_id', 'type', 'payment_date', 'amount', 'method', 'reference_no', 'balance_before', 'balance_after',
    'idempotency_key', 'status', 'reason', 'note', 'received_by',
])]
class Payment extends Model
{
    use Auditable;

    public const TYPES = ['payment', 'refund'];
    public const METHODS = ['cash', 'bank_transfer', 'mobile_banking', 'card', 'other'];
    public const STATUSES = ['completed', 'voided'];

    /** Columns that may still change after the row is written (voiding). */
    private const MUTABLE = ['status', 'voided_at', 'voided_by', 'void_reason', 'updated_at'];

    protected function casts(): array
    {
        return [
            'enrollment_id' => 'integer',
            'payment_date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Payment $payment) {
            $illegal = array_diff(array_keys($payment->getDirty()), self::MUTABLE);
            if ($illegal || $payment->getOriginal('status') === 'voided') {
                throw new LogicException('A recorded payment cannot be modified. Void it and record a new one.');
            }
        });
        static::deleting(fn () => throw new LogicException('Payments cannot be deleted. Void the payment instead.'));
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    protected function scopeCompleted(Builder $query): void
    {
        $query->where('payments.status', 'completed');
    }

    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->branchScope() !== null) {
            $query->whereHas('enrollment', fn ($e) => $e->visibleTo($user));
        }
    }
}
