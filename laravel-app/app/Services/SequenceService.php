<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gap-free, concurrency-safe counters (student codes, invoice numbers).
 * Must be called inside a transaction: the counter row stays locked until commit, so two
 * simultaneous registrations or payments can never receive the same number.
 */
class SequenceService
{
    public function next(string $name): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('SequenceService::next() must run inside a database transaction.');
        }

        DB::table('number_sequences')->insertOrIgnore(['name' => $name, 'last_value' => 0]);
        $current = (int) DB::table('number_sequences')->where('name', $name)->lockForUpdate()->value('last_value');
        $next = $current + 1;
        DB::table('number_sequences')->where('name', $name)->update(['last_value' => $next]);

        return $next;
    }

    public function nextStudentCode(): string
    {
        return 'STU-' . str_pad((string) $this->next('student'), 6, '0', STR_PAD_LEFT);
    }

    /** e.g. INV-2026-000001 (numbering restarts every year) */
    public function nextInvoiceNumber(int $year): string
    {
        return "INV-{$year}-" . str_pad((string) $this->next("invoice-{$year}"), 6, '0', STR_PAD_LEFT);
    }
}
