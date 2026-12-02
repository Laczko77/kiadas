<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProcessRecurringTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'expenses:process-recurring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Létrehozza a mai napra esedékes aktív ismétlődő tranzakciókat.';

    public function handle(): int
    {
        $today = Carbon::today();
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

        $this->info("Feldolgozott ismétlődő tételek: {$processedCount}");

        return self::SUCCESS;
    }
}
