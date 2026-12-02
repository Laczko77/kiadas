<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard defaults to current month and returns monthly KPIs, category breakdown, 12-month trend, and recent transactions', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

    try {
        $user = User::factory()->create();
        $salary = Category::factory()->income()->create(['name' => 'Fizetés', 'color' => '#10b981']);
        $housing = Category::factory()->expense()->create(['name' => 'Lakhatás', 'color' => '#6366f1']);
        $food = Category::factory()->expense()->create(['name' => 'Élelmiszer', 'color' => '#f59e0b']);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'type' => TransactionType::Income,
            'amount_minor' => 50000000,
            'date' => '2026-12-01',
            'description' => 'Decemberi bér',
        ]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $housing->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 18000000,
            'date' => '2026-12-05',
            'description' => 'Albérlet',
        ]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 2000000,
            'date' => '2026-12-10',
            'description' => 'Bevásárlás',
        ]);

        // Previous month data for MoM comparison
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'type' => TransactionType::Income,
            'amount_minor' => 45000000,
            'date' => '2026-11-01',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('selectedMonth', '2026-12')
                ->where('monthMeta.label', '2026. december')
                ->where('monthMeta.previous_month', '2026-11')
                ->where('monthMeta.next_month', '2027-01')
                ->where('monthMeta.is_current_month', true)
                ->where('summary.income_minor', 50000000)
                ->where('summary.expense_minor', 20000000)
                ->where('summary.balance_minor', 30000000)
                ->where('summary.income_formatted', '500 000,00 Ft')
                ->where('summary.expense_formatted', '200 000,00 Ft')
                ->where('summary.balance_formatted', '300 000,00 Ft')
                ->where('comparison.income_delta_minor', 5000000)
                ->where('comparison.income_delta_formatted', '+50 000,00 Ft')
                ->where('comparison.expense_to_income_percent', 40)
                ->where('comparison.savings_rate_percent', 60)
                ->has('categoryBreakdown', 2)
                ->where('categoryBreakdown.0.category_name', 'Lakhatás')
                ->where('categoryBreakdown.0.category_color', '#6366f1')
                ->where('categoryBreakdown.0.share_percent', 90)
                ->where('categoryBreakdown.1.category_name', 'Élelmiszer')
                ->where('categoryBreakdown.1.share_percent', 10)
                ->has('yearlyTrend', 12)
                ->where('yearlyTrend.0.month', '2026-01')
                ->where('yearlyTrend.10.month', '2026-11')
                ->where('yearlyTrend.10.income_minor', 45000000)
                ->where('yearlyTrend.11.month', '2026-12')
                ->where('yearlyTrend.11.balance_formatted', '300 000,00 Ft')
                ->where('monthStats.transaction_count', 3)
                ->where('monthStats.income_count', 1)
                ->where('monthStats.expense_count', 2)
                ->has('recentTransactions', 3)
                ->where('recentTransactions.0.description', 'Bevásárlás')
            );
    } finally {
        Carbon::setTestNow();
    }
});

test('dashboard switches months accurately across year boundaries and handles empty months', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

    try {
        $user = User::factory()->create();
        $food = Category::factory()->expense()->create(['name' => 'Élelmiszer', 'color' => '#f59e0b']);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 1250000,
            'date' => '2026-01-20',
            'description' => 'Januári költés',
        ]);

        // Month with data across year boundary
        $this->actingAs($user)
            ->get('/dashboard?month=2026-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('selectedMonth', '2026-01')
                ->where('monthMeta.label', '2026. január')
                ->where('monthMeta.previous_month', '2025-12')
                ->where('monthMeta.next_month', '2026-02')
                ->where('monthMeta.is_current_month', false)
                ->where('summary.income_minor', 0)
                ->where('summary.expense_minor', 1250000)
                ->where('summary.balance_minor', -1250000)
                ->has('categoryBreakdown', 1)
                ->where('yearlyTrend.0.month', '2025-02')
                ->where('yearlyTrend.11.month', '2026-01')
            );

        // Empty month returns clean empty arrays and zero totals
        $this->actingAs($user)
            ->get('/dashboard?month=2026-05')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('selectedMonth', '2026-05')
                ->where('summary.income_minor', 0)
                ->where('summary.expense_minor', 0)
                ->where('summary.balance_minor', 0)
                ->has('categoryBreakdown', 0)
                ->has('recentTransactions', 0)
                ->where('monthStats.transaction_count', 0)
                ->has('yearlyTrend', 12)
            );
    } finally {
        Carbon::setTestNow();
    }
});

test('dashboard falls back to current month on invalid month query and isolates other users data', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

    try {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $food = Category::factory()->expense()->create();

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 9999900,
            'date' => '2026-12-10',
            'description' => 'Másik felhasználó tétele',
        ]);

        $this->actingAs($user)
            ->get('/dashboard?month=invalid-month')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('selectedMonth', '2026-12')
                ->where('summary.income_minor', 0)
                ->where('summary.expense_minor', 0)
                ->where('summary.balance_minor', 0)
                ->has('categoryBreakdown', 0)
                ->has('recentTransactions', 0)
            );
    } finally {
        Carbon::setTestNow();
    }
});
