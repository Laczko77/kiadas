<?php

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

test('database schema contains all required tables, columns, and composite/unique indexes', function () {
    expect(Schema::hasColumns('categories', ['id', 'user_id', 'name', 'type', 'color', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('transactions', ['id', 'user_id', 'category_id', 'type', 'amount_minor', 'date', 'description', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('budgets', ['id', 'user_id', 'category_id', 'month', 'limit_minor', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('recurring_transactions', ['id', 'user_id', 'category_id', 'type', 'amount_minor', 'description', 'day_of_month', 'last_run_at', 'is_active', 'created_at', 'updated_at']))->toBeTrue();

    $transactionIndexes = collect(Schema::getIndexes('transactions'))->keyBy('name');
    expect($transactionIndexes->has('idx_transactions_user_date'))->toBeTrue()
        ->and($transactionIndexes['idx_transactions_user_date']['columns'])->toBe(['user_id', 'date'])
        ->and($transactionIndexes->has('idx_transactions_user_type_date'))->toBeTrue()
        ->and($transactionIndexes['idx_transactions_user_type_date']['columns'])->toBe(['user_id', 'type', 'date'])
        ->and($transactionIndexes->has('idx_transactions_category'))->toBeTrue();

    $budgetIndexes = collect(Schema::getIndexes('budgets'))->keyBy('name');
    expect($budgetIndexes->has('budgets_user_category_month_unique'))->toBeTrue()
        ->and($budgetIndexes['budgets_user_category_month_unique']['unique'])->toBeTrue()
        ->and($budgetIndexes['budgets_user_category_month_unique']['columns'])->toBe(['user_id', 'category_id', 'month'])
        ->and($budgetIndexes->has('idx_budgets_user_month'))->toBeTrue()
        ->and($budgetIndexes['idx_budgets_user_month']['columns'])->toBe(['user_id', 'month']);

    $recurringIndexes = collect(Schema::getIndexes('recurring_transactions'))->keyBy('name');
    expect($recurringIndexes->has('idx_recurring_user_active_day'))->toBeTrue()
        ->and($recurringIndexes['idx_recurring_user_active_day']['columns'])->toBe(['user_id', 'is_active', 'day_of_month']);
});

test('budgets table enforces unique user, category, and month constraint', function () {
    $user = User::factory()->create();
    $category = Category::factory()->expense()->create();

    Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'month' => '2026-12',
        'limit_minor' => 5000000,
    ]);

    expect(fn () => Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'month' => '2026-12',
        'limit_minor' => 6000000,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('eloquent models cast attributes properly and isolate available categories per user', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $globalExpense = Category::factory()->expense()->create(['name' => 'Globális kiadás']);
    $globalIncome = Category::factory()->income()->create(['name' => 'Globális bevétel']);
    $ownExpense = Category::factory()->expense()->forUser($userA)->create(['name' => 'Saját kiadás']);
    $otherExpense = Category::factory()->expense()->forUser($userB)->create(['name' => 'Másik felhasználó']);

    $availableForA = Category::availableFor($userA)->ofType(TransactionType::Expense)->pluck('id');

    expect($availableForA)->toContain($globalExpense->id, $ownExpense->id)
        ->not->toContain($globalIncome->id, $otherExpense->id)
        ->and($globalExpense->isGlobal())->toBeTrue()
        ->and($ownExpense->isGlobal())->toBeFalse();

    $transaction = Transaction::factory()->create([
        'user_id' => $userA->id,
        'category_id' => $ownExpense->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 125050,
        'date' => '2026-12-01',
    ]);

    expect($transaction->type)->toBe(TransactionType::Expense)
        ->and($transaction->amount_minor)->toBeInt()->toBe(125050)
        ->and($transaction->money())->toEqual(Money::fromMinor(125050))
        ->and($transaction->date->toDateString())->toBe('2026-12-01')
        ->and($userA->transactions()->count())->toBe(1);
});

test('recurring transaction dueOn scope respects active status, day of month, and monthly idempotency', function () {
    $user = User::factory()->create();
    $category = Category::factory()->expense()->create();
    $today = Carbon::parse('2026-12-15');

    $dueNeverRun = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'day_of_month' => 15,
        'last_run_at' => null,
        'is_active' => true,
    ]);

    $dueLastMonth = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'day_of_month' => 15,
        'last_run_at' => '2026-11-15',
        'is_active' => true,
    ]);

    $alreadyRanThisMonth = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'day_of_month' => 15,
        'last_run_at' => '2026-12-15',
        'is_active' => true,
    ]);

    $inactiveItem = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'day_of_month' => 15,
        'last_run_at' => null,
        'is_active' => false,
    ]);

    $differentDay = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'day_of_month' => 5,
        'last_run_at' => null,
        'is_active' => true,
    ]);

    $dueIds = RecurringTransaction::dueOn($today)->pluck('id');

    expect($dueIds)->toContain($dueNeverRun->id, $dueLastMonth->id)
        ->not->toContain($alreadyRanThisMonth->id, $inactiveItem->id, $differentDay->id);
});

test('database seeder creates realistic demo data idempotently with exceeded budget', function () {
    $this->seed(DatabaseSeeder::class);

    $demoUser = User::where('email', 'demo@expenses.test')->first();
    expect($demoUser)->not->toBeNull()
        ->and(Hash::check('password', $demoUser->password))->toBeTrue();

    $categories = Category::whereNull('user_id')->get();
    expect($categories)->toHaveCount(6)
        ->and($categories->pluck('name')->all())->toEqualCanonicalizing([
            'Fizetés',
            'Lakhatás',
            'Élelmiszer',
            'Közlekedés',
            'Szórakozás',
            'Rezsi',
        ]);

    $transactionCount = $demoUser->transactions()->count();
    expect($transactionCount)->toBeGreaterThanOrEqual(50)
        ->toBeLessThanOrEqual(100);

    $distinctMonths = $demoUser->transactions()
        ->get()
        ->map(fn (Transaction $t) => $t->date->format('Y-m'))
        ->unique()
        ->count();
    expect($distinctMonths)->toBeGreaterThanOrEqual(6);

    $currentMonth = now()->format('Y-m');
    $budgets = $demoUser->budgets()->where('month', $currentMonth)->get();
    expect($budgets)->toHaveCount(3);

    $monthStart = now()->startOfMonth()->toDateString();
    $monthEnd = now()->endOfMonth()->toDateString();

    $hasExceededBudget = $budgets->contains(function (Budget $budget) use ($demoUser, $monthStart, $monthEnd): bool {
        $spent = (int) Transaction::forUser($demoUser)
            ->betweenDates($monthStart, $monthEnd)
            ->where('category_id', $budget->category_id)
            ->sum('amount_minor');

        return $spent > $budget->limit_minor;
    });

    expect($hasExceededBudget)->toBeTrue()
        ->and($demoUser->recurringTransactions()->count())->toBe(2);

    // Re-running DatabaseSeeder should remain idempotent
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'demo@expenses.test')->count())->toBe(1)
        ->and(Category::whereNull('user_id')->count())->toBe(6)
        ->and($demoUser->transactions()->count())->toBe($transactionCount)
        ->and($demoUser->budgets()->count())->toBe(3)
        ->and($demoUser->recurringTransactions()->count())->toBe(2);
});
