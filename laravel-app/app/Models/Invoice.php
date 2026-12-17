<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * A finalized receipt for one payment. Once issued it cannot be edited or deleted;
 * the only allowed change is marking it void when its payment is voided.
 */
#[Fillable([
    'invoice_number', 'payment_id', 'branch_id', 'issue_date', 'subtotal', 'discount_amount', 'total',
    'previous_balance', 'amount_paid', 'balance_due', 'currency', 'exchange_rate', 'snapshot', 'status', 'issued_by',
])]
class Invoice extends Model
{
    use Auditable;

    public const STATUSES = ['issued', 'void'];

    private const MUTABLE = ['status', 'voided_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'payment_id' => 'integer',
            'branch_id' => 'integer',
            'issue_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'exchange_rate' => 'decimal:2',
            'snapshot' => 'array',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            $illegal = array_diff(array_keys($invoice->getDirty()), self::MUTABLE);
            if ($illegal || $invoice->getOriginal('status') === 'void') {
                throw new LogicException('A finalized invoice cannot be modified.');
            }
        });
        static::deleting(fn () => throw new LogicException('Invoices cannot be deleted.'));
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Totals agree with the lines and with the payment: items sum to the subtotal, total = subtotal − discount,
     * balance due = previous balance − amount paid, and the amount paid equals the payment amount.
     */
    public function isConsistent(): bool
    {
        $this->loadMissing(['items', 'payment']);
        $itemsTotal = $this->items->sum(fn ($i) => Money::toCents($i->amount));

        return $itemsTotal === Money::toCents($this->subtotal)
            && Money::toCents($this->total) === Money::toCents($this->subtotal) - Money::toCents($this->discount_amount)
            && Money::toCents($this->balance_due) === Money::toCents($this->previous_balance) - Money::toCents($this->amount_paid)
            && Money::toCents($this->amount_paid) === Money::toCents($this->payment?->amount);
    }

    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        if (($scope = $user->branchScope()) !== null) {
            $query->where('invoices.branch_id', $scope);
        }
    }
}
