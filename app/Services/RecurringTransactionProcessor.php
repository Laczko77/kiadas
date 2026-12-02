<?php

namespace App\Services;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringTransactionProcessor
{
    /**
     * Process all active recurring transactions due on the given date (defaults to today)
     * inside per-record pessimistic-locked transactions to guarantee idempotency.
     */
    public function processDueTransactions(?Carbon $date = null): int
    {
        $today = ($date ?? Carbon::today())->copy();
        $todayString = $today->toDateString();

        $dueIds = RecurringTransaction::query()
            ->dueOn($today)
            ->orderBy('id')
            ->pluck('id');

        $processedCount = 0;

        foreach ($dueIds as $recurringId) {
            $wasProcessed = DB::transaction(function () use ($recurringId, $today, $todayString): bool {
                $recurring = RecurringTransaction::query()
                    ->dueOn($today)
                    ->lockForUpdate()
                    ->find($recurringId);

                if (! $recurring) {
                    return false;
                }

                Transaction::query()->create([
                    'user_id' => $recurring->user_id,
                    'category_id' => $recurring->category_id,
                    'type' => $recurring->type,
                    'amount_minor' => $recurring->amount_minor,
                    'date' => $todayString,
                    'description' => $recurring->description,
                ]);

                $recurring->update([
                    'last_run_at' => $todayString,
                ]);

                return true;
            });

            if ($wasProcessed) {
                $processedCount++;
            }
        }

        return $processedCount;
    }
}
