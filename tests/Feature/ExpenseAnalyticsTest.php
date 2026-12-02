<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ExpenseAnalyticsService;
use Illuminate\Support\Facades\DB;

test('monthly summary and category breakdown aggregate exact integer minor units via SQL SUM and GROUP BY', function () {
    $service = app(ExpenseAnalyticsService::class);
    $user = User::factory()->create();

    $salary = Category::factory()->income()->create(['name' => 'Fizetés', 'color' => '#10b981']);
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer', 'color' => '#f59e0b']);
    $transport = Category::factory()->expense()->create(['name' => 'Közlekedés', 'color' => '#3b82f6']);

    // Precision trap amounts: 1999 + 10 + 20 + 70 = 2099 exact minor units
    foreach ([1999, 10, 20, 70] as $minor) {
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount_minor' => $minor,
            'date' => '2026-11-15',
        ]);
    }

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $transport->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 950000,
        'date' => '2026-11-10',
    ]);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 50000000,
        'date' => '2026-11-01',
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $summary = $service->monthlySummary($user, '2026-11');
    $breakdown = $service->monthlyCategoryBreakdown($user, '2026-11');

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($summary['income_minor'])->toBeInt()->toBe(50000000)
        ->and($summary['expense_minor'])->toBeInt()->toBe(952099)
        ->and($summary['balance_minor'])->toBeInt()->toBe(49047901)
        ->and($summary['income_formatted'])->toBe('500 000,00 Ft')
        ->and($summary['expense_formatted'])->toBe('9 520,99 Ft')
        ->and($summary['balance_formatted'])->toBe('490 479,01 Ft');

    $summaryWithCounts = $service->monthlySummaryWithCounts($user, '2026-11');
    expect($summaryWithCounts['income_count'])->toBe(1)
        ->and($summaryWithCounts['expense_count'])->toBe(5)
        ->and($summaryWithCounts['transaction_count'])->toBe(6);

    expect($breakdown)->toHaveCount(2)
        ->and($breakdown[0]['category_id'])->toBe($transport->id)
        ->and($breakdown[0]['total_minor'])->toBe(950000)
        ->and($breakdown[0]['category_color'])->toBe('#3b82f6')
        ->and($breakdown[1]['category_id'])->toBe($food->id)
        ->and($breakdown[1]['total_minor'])->toBe(2099)
        ->and($breakdown[1]['total_formatted'])->toBe('20,99 Ft');

    expect($queries)->toHaveCount(2)
        ->and(strtoupper($queries[0]['query']))->toContain('SUM(')->toContain('GROUP BY')
        ->and(strtoupper($queries[1]['query']))->toContain('SUM(')->toContain('GROUP BY');
});

test('monthly aggregations strictly respect month boundaries and exclude other users', function () {
    $service = app(ExpenseAnalyticsService::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);

    // Inside November 2026 boundaries (first and last day)
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 100000,
        'date' => '2026-11-01',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 250000,
        'date' => '2026-11-30',
    ]);

    // Outside November (last day of Oct, first day of Dec)
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 999900,
        'date' => '2026-10-31',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 888800,
        'date' => '2026-12-01',
    ]);

    // Other user's data in same month
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 777700,
        'date' => '2026-11-15',
    ]);
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 666600,
        'date' => '2026-11-15',
    ]);

    $summary = $service->monthlySummary($user, '2026-11');
    $breakdown = $service->monthlyCategoryBreakdown($user, '2026-11');

    expect($summary['income_minor'])->toBe(0)
        ->and($summary['expense_minor'])->toBe(350000)
        ->and($summary['balance_minor'])->toBe(-350000)
        ->and($breakdown)->toHaveCount(1)
        ->and($breakdown[0]['total_minor'])->toBe(350000)
        ->and($breakdown[0]['share_percent'])->toBe(100.0);
});

test('monthly summary handles leap year February boundaries cleanly', function () {
    $service = app(ExpenseAnalyticsService::class);
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create();

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 50000,
        'date' => '2024-02-29',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 90000,
        'date' => '2024-03-01',
    ]);

    $summary = $service->monthlySummary($user, '2024-02');

    expect($summary['expense_minor'])->toBe(50000);
});

test('yearly trend returns 12 consecutive months filling empty months with zero and isolating user data', function () {
    $service = app(ExpenseAnalyticsService::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $salary = Category::factory()->income()->create();
    $food = Category::factory()->expense()->create();

    // Out of 12-month window (2026-01 .. 2026-12)
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 999999,
        'date' => '2025-12-31',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 888888,
        'date' => '2027-01-01',
    ]);

    // Inside window: 2026-01, 2026-06, 2026-12
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 30000000,
        'date' => '2026-01-05',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 12000000,
        'date' => '2026-06-15',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 40000000,
        'date' => '2026-12-01',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 15000000,
        'date' => '2026-12-10',
    ]);

    // Other user's transaction in 2026-06
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 50000000,
        'date' => '2026-06-20',
    ]);

    $trend = $service->yearlyTrend($user, '2026-12')->keyBy('month');

    expect($trend)->toHaveCount(12)
        ->and($trend->keys()->all())->toBe([
            '2026-01', '2026-02', '2026-03', '2026-04',
            '2026-05', '2026-06', '2026-07', '2026-08',
            '2026-09', '2026-10', '2026-11', '2026-12',
        ])
        ->and($trend['2026-01']['income_minor'])->toBe(30000000)
        ->and($trend['2026-01']['expense_minor'])->toBe(0)
        ->and($trend['2026-02']['income_minor'])->toBe(0)
        ->and($trend['2026-02']['expense_minor'])->toBe(0)
        ->and($trend['2026-06']['income_minor'])->toBe(0)
        ->and($trend['2026-06']['expense_minor'])->toBe(12000000)
        ->and($trend['2026-06']['balance_minor'])->toBe(-12000000)
        ->and($trend['2026-12']['income_minor'])->toBe(40000000)
        ->and($trend['2026-12']['expense_minor'])->toBe(15000000)
        ->and($trend['2026-12']['balance_minor'])->toBe(25000000);
});

test('analytics service rejects invalid month format', function (string $invalidMonth) {
    $service = app(ExpenseAnalyticsService::class);
    $user = User::factory()->create();

    expect(fn () => $service->monthlySummary($user, $invalidMonth))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'month 13' => ['2026-13'],
    'month 00' => ['2026-00'],
    'missing zero' => ['2026-5'],
    'full date' => ['2026-12-01'],
    'random string' => ['invalid'],
]);
