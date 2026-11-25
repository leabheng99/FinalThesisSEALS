<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['invoice_id', 'description', 'quantity', 'unit_label', 'unit_price', 'amount', 'sort_order'])]
class InvoiceItem extends Model
{
    protected function casts(): array
    {
        return [
            'invoice_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Invoice lines cannot be modified.'));
        static::deleting(fn () => throw new LogicException('Invoice lines cannot be deleted.'));
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
