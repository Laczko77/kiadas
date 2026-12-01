<?php

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(CategorySeeder::class);

        $demoUser = User::query()->firstOrCreate(
            ['email' => 'demo@expenses.test'],
            [
                'name' => 'Demo Felhasználó',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $categories = Category::query()
            ->whereNull('user_id')
            ->get()
            ->keyBy('name');

        if ($demoUser->transactions()->doesntExist()) {
            $this->seedTransactions($demoUser, $categories);
        }

        $this->seedBudgets($demoUser, $categories);
        $this->seedRecurringTransactions($demoUser, $categories);
    }

    /**
     * @param  Collection<string, Category>  $categories
     */
    private function seedTransactions(User $user, Collection $categories): void
    {
        $today = now();
        $rows = [];

        for ($monthsAgo = 11; $monthsAgo >= 1; $monthsAgo--) {
            $monthStart = $today->copy()->subMonthsNoOverflow($monthsAgo)->startOfMonth();

            $rows[] = [
                'category_id' => $categories['Fizetés']->id,
                'type' => TransactionType::Income->value,
                'amount_minor' => (460000 + ($monthsAgo % 4) * 15000) * 100,
                'date' => $monthStart->copy()->day(1)->toDateString(),
                'description' => 'Havi munkabér',
            ];

            $rows[] = [
                'category_id' => $categories['Lakhatás']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => 18000000,
                'date' => $monthStart->copy()->day(5)->toDateString(),
                'description' => 'Havi albérlet',
            ];

            $rows[] = [
                'category_id' => $categories['Rezsi']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => (32000 + ($monthsAgo % 3) * 4500) * 100,
                'date' => $monthStart->copy()->day(12)->toDateString(),
                'description' => 'Villany, gáz és közös költség',
            ];

            $rows[] = [
                'category_id' => $categories['Élelmiszer']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => (24500 + ($monthsAgo % 5) * 2000) * 100,
                'date' => $monthStart->copy()->day(8)->toDateString(),
                'description' => 'Heti nagybevásárlás',
            ];

            $rows[] = [
                'category_id' => $categories['Élelmiszer']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => (18500 + ($monthsAgo % 4) * 2500) * 100,
                'date' => $monthStart->copy()->day(20)->toDateString(),
                'description' => 'Bevásárlás és piac',
            ];

            $rows[] = [
                'category_id' => $categories['Közlekedés']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => (9500 + ($monthsAgo % 3) * 3500) * 100,
                'date' => $monthStart->copy()->day(6)->toDateString(),
                'description' => 'Bérlet és közlekedés',
            ];

            $rows[] = [
                'category_id' => $categories['Szórakozás']->id,
                'type' => TransactionType::Expense->value,
                'amount_minor' => (8500 + ($monthsAgo % 4) * 4000) * 100,
                'date' => $monthStart->copy()->day(18)->toDateString(),
                'description' => 'Mozi, vacsora és kikapcsolódás',
            ];
        }

        // Current month deterministic transactions so dashboard KPIs and all 3 budget states work immediately
        $currentStart = $today->copy()->startOfMonth();
        $maxDay = $today->day;

        $currentMonthItems = [
            ['Fizetés', TransactionType::Income, 48500000, 1, 'Havi munkabér'],
            ['Lakhatás', TransactionType::Expense, 18000000, 1, 'Havi albérlet'],
            ['Rezsi', TransactionType::Expense, 3650000, 1, 'Rezsi és internet'],
            ['Élelmiszer', TransactionType::Expense, 3850000, 1, 'Havi nagybevásárlás'],
            ['Élelmiszer', TransactionType::Expense, 3400000, 1, 'Szupermarket és pékség'],
            ['Közlekedés', TransactionType::Expense, 1850000, 1, 'Havi bérlet és üzemanyag'],
            ['Szórakozás', TransactionType::Expense, 1650000, 1, 'Baráti vacsora'],
            ['Szórakozás', TransactionType::Expense, 1000000, 1, 'Mozi és koncertjegy'],
        ];

        foreach ($currentMonthItems as [$categoryName, $type, $amountMinor, $day, $description]) {
            $rows[] = [
                'category_id' => $categories[$categoryName]->id,
                'type' => $type->value,
                'amount_minor' => $amountMinor,
                'date' => $currentStart->copy()->day(min($day, $maxDay))->toDateString(),
                'description' => $description,
            ];
        }

        $now = now();

        foreach ($rows as &$row) {
            $row['user_id'] = $user->id;
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        Transaction::query()->insert($rows);
    }

    /**
     * @param  Collection<string, Category>  $categories
     */
    private function seedBudgets(User $user, Collection $categories): void
    {
        $currentMonth = now()->format('Y-m');

        $budgets = [
            // 72 500 Ft / 60 000 Ft -> 120.8% (piros túllépés figyelmeztetés)
            ['Élelmiszer', 6000000],
            // 26 500 Ft / 30 000 Ft -> 88.3% (sárga figyelmeztető sáv)
            ['Szórakozás', 3000000],
            // 18 500 Ft / 40 000 Ft -> 46.3% (zöld normál sáv)
            ['Közlekedés', 4000000],
        ];

        foreach ($budgets as [$categoryName, $limitMinor]) {
            Budget::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'category_id' => $categories[$categoryName]->id,
                    'month' => $currentMonth,
                ],
                [
                    'limit_minor' => $limitMinor,
                ],
            );
        }
    }

    /**
     * @param  Collection<string, Category>  $categories
     */
    private function seedRecurringTransactions(User $user, Collection $categories): void
    {
        $recurring = [
            [
                'category_id' => $categories['Lakhatás']->id,
                'type' => TransactionType::Expense,
                'amount_minor' => 18000000,
                'description' => 'Havi albérlet',
                'day_of_month' => 5,
                'last_run_at' => now()->subMonthNoOverflow()->startOfMonth()->addDays(4)->toDateString(),
                'is_active' => true,
            ],
            [
                'category_id' => $categories['Rezsi']->id,
                'type' => TransactionType::Expense,
                'amount_minor' => 1199000,
                'description' => 'Internet és streaming előfizetés',
                'day_of_month' => 15,
                'last_run_at' => null,
                'is_active' => true,
            ],
        ];

        foreach ($recurring as $item) {
            RecurringTransaction::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'description' => $item['description'],
                ],
                $item,
            );
        }
    }
}
