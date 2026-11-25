<?php

namespace App\Support;

/**
 * Exact money arithmetic in integer cents (avoids floating point drift such as 0.1 + 0.2).
 * Amounts are stored as DECIMAL(12,2) and exchanged with the API as numbers with 2 decimals.
 */
final class Money
{
    public static function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Round a cents amount multiplied by a (percentage) factor, half up.
     */
    public static function percentOf(int $cents, float $percent): int
    {
        return (int) round($cents * $percent / 100);
    }
}
