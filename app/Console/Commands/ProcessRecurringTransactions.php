<?php

namespace App\Console\Commands;

use App\Services\RecurringTransactionProcessor;
use Illuminate\Console\Command;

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

    public function handle(RecurringTransactionProcessor $processor): int
    {
        $processedCount = $processor->processDueTransactions();

        $this->info("Feldolgozott ismétlődő tételek: {$processedCount}");

        return self::SUCCESS;
    }
}
