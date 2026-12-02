<?php

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetStatusService;
use Inertia\Testing\AssertableInertia as Assert;

test('budget status service accurately classifies ok, warning, and exceeded thresholds', function (
    int $spentMinor,
    string $expectedStatus,
    bool $expectedWarning,
    bool $expectedExceeded,
    ?string $expectedAlert,
    float $expectedUsagePercent,
) {
    $service = app(BudgetStatusService::class);
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer', 'color' => '#f59e0b']);

    Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'month' => '2026-12',
        'limit_minor' => 100000,
    ]);

    if ($spentMinor > 0) {
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount_minor' => $spentMinor,
            'date' => '2026-12-10',
        ]);
    }

    $evaluated = $service->forUserAndMonth($user, '2026-12');

    expect($evaluated)->toHaveCount(1)
        ->and($evaluated[0]['spent_minor'])->toBe($spentMinor)
        ->and($evaluated[0]['limit_minor'])->toBe(100000)
        ->and($evaluated[0]['status'])->toBe($expectedStatus)
        ->and($evaluated[0]['is_warning'])->toBe($expectedWarning)
        ->and($evaluated[0]['is_exceeded'])->toBe($expectedExceeded)
        ->and($evaluated[0]['alert_message'])->toBe($expectedAlert)
        ->and($evaluated[0]['usage_percent'])->toBe($expectedUsagePercent);
})->with([
    '0.0% zero spent' => [0, BudgetStatusService::STATUS_OK, false, false, null, 0.0],
    '79.9% just under warning' => [79900, BudgetStatusService::STATUS_OK, false, false, null, 79.9],
    '79.99% rounding trap stays ok' => [79990, BudgetStatusService::STATUS_OK, false, false, null, 79.9],
    '80.0% exact warning start' => [80000, BudgetStatusService::STATUS_WARNING, true, false, 'Közel a havi keret határához', 80.0],
    '100.0% exact limit stays warning' => [100000, BudgetStatusService::STATUS_WARNING, true, false, 'Közel a havi keret határához', 100.0],
    '100.01% rounding trap triggers exceeded' => [100010, BudgetStatusService::STATUS_EXCEEDED, false, true, 'Költségkeret túllépve!', 100.1],
    '100.1% exceeded' => [100100, BudgetStatusService::STATUS_EXCEEDED, false, true, 'Költségkeret túllépve!', 100.1],
]);

test('budget evaluation excludes other months and other users transactions', function () {
    $service = app(BudgetStatusService::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);

    Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'month' => '2026-12',
        'limit_minor' => 5000000,
    ]);

    // User's spending inside 2026-12
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 2000000,
        'date' => '2026-12-01',
    ]);

    // User's spending outside 2026-12
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 9000000,
        'date' => '2026-11-30',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 9000000,
        'date' => '2027-01-01',
    ]);

    // Other user's spending inside 2026-12
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 8000000,
        'date' => '2026-12-15',
    ]);

    $evaluated = $service->forUserAndMonth($user, '2026-12');

    expect($evaluated)->toHaveCount(1)
        ->and($evaluated[0]['spent_minor'])->toBe(2000000)
        ->and($evaluated[0]['remaining_minor'])->toBe(3000000)
        ->and($evaluated[0]['status'])->toBe(BudgetStatusService::STATUS_OK);
});

test('user can create, update, and delete budgets and duplicate category-month is rejected', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);
    $transport = Category::factory()->expense()->create(['name' => 'Közlekedés']);

    // Create budget
    $this->actingAs($user)
        ->post('/budgets', [
            'category_id' => $food->id,
            'month' => '2026-12',
            'limit' => '60000,50',
        ])
        ->assertRedirect('/budgets?month=2026-12');

    $budget = Budget::where('user_id', $user->id)->firstOrFail();
    expect($budget->limit_minor)->toBe(6000050)
        ->and($budget->month)->toBe('2026-12');

    // Duplicate (user_id, category_id, month) rejected cleanly
    $this->actingAs($user)
        ->from('/budgets?month=2026-12')
        ->post('/budgets', [
            'category_id' => $food->id,
            'month' => '2026-12',
            'limit' => '75000',
        ])
        ->assertSessionHasErrors('category_id');

    expect(Budget::where('user_id', $user->id)->count())->toBe(1);

    // Same category in another month is allowed
    $this->actingAs($user)
        ->post('/budgets', [
            'category_id' => $food->id,
            'month' => '2027-01',
            'limit' => '65000',
        ])
        ->assertRedirect('/budgets?month=2027-01');

    // Same category and month for another user is allowed
    $this->actingAs($otherUser)
        ->post('/budgets', [
            'category_id' => $food->id,
            'month' => '2026-12',
            'limit' => '80000',
        ])
        ->assertRedirect('/budgets?month=2026-12');

    // Update existing budget limit & category
    $this->actingAs($user)
        ->put("/budgets/{$budget->id}", [
            'category_id' => $transport->id,
            'month' => '2026-12',
            'limit' => '45000',
        ])
        ->assertRedirect('/budgets?month=2026-12');

    expect($budget->fresh()->limit_minor)->toBe(4500000)
        ->and($budget->fresh()->category_id)->toBe($transport->id);

    // Delete budget
    $this->actingAs($user)
        ->delete("/budgets/{$budget->id}")
        ->assertRedirect('/budgets?month=2026-12');

    $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
});

test('budget validation rejects income categories, invalid amounts, and other users budgets return 403', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);
    $otherCustom = Category::factory()->expense()->forUser($otherUser)->create();

    $this->actingAs($user)
        ->from('/budgets')
        ->post('/budgets', [
            'category_id' => $salary->id,
            'month' => '2026-12',
            'limit' => '50000',
        ])
        ->assertSessionHasErrors('category_id');

    $this->actingAs($user)
        ->from('/budgets')
        ->post('/budgets', [
            'category_id' => $otherCustom->id,
            'month' => '2026-12',
            'limit' => '50000',
        ])
        ->assertSessionHasErrors('category_id');

    $this->actingAs($user)
        ->from('/budgets')
        ->post('/budgets', [
            'category_id' => $food->id,
            'month' => '2026-12',
            'limit' => '0',
        ])
        ->assertSessionHasErrors('limit');

    $otherBudget = Budget::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $food->id,
        'month' => '2026-12',
    ]);

    $this->actingAs($user)
        ->put("/budgets/{$otherBudget->id}", [
            'category_id' => $food->id,
            'month' => '2026-12',
            'limit' => '10000',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete("/budgets/{$otherBudget->id}")
        ->assertForbidden();
});

test('budgets page and dashboard display month-scoped budget progress and exceeded alerts', function () {
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer', 'color' => '#f59e0b']);
    $fun = Category::factory()->expense()->create(['name' => 'Szórakozás', 'color' => '#ec4899']);
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);

    Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'month' => '2026-12',
        'limit_minor' => 6000000,
    ]);
    Budget::factory()->create([
        'user_id' => $user->id,
        'category_id' => $fun->id,
        'month' => '2026-12',
        'limit_minor' => 3000000,
    ]);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 7250000,
        'date' => '2026-12-05',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $fun->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 2650000,
        'date' => '2026-12-06',
    ]);

    $this->actingAs($user)
        ->get('/budgets?month=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Budgets/Index')
            ->where('selectedMonth', '2026-12')
            ->where('budgetSummary.total_count', 2)
            ->where('budgetSummary.exceeded_count', 1)
            ->where('budgetSummary.warning_count', 1)
            ->where('budgets.0.category_name', 'Élelmiszer')
            ->where('budgets.0.status', BudgetStatusService::STATUS_EXCEEDED)
            ->where('budgets.0.alert_message', 'Költségkeret túllépve!')
            ->where('budgets.1.category_name', 'Szórakozás')
            ->where('budgets.1.status', BudgetStatusService::STATUS_WARNING)
            ->where('expenseCategories', fn ($cats) => collect($cats)->pluck('id')->doesntContain($salary->id))
        );

    $this->actingAs($user)
        ->get('/dashboard?month=2026-12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->has('budgets', 2)
            ->where('budgetSummary.exceeded_count', 1)
            ->where('budgets.0.status', BudgetStatusService::STATUS_EXCEEDED)
        );

    // Month with no budgets clears dashboard budgets cleanly
    $this->actingAs($user)
        ->get('/dashboard?month=2026-11')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->has('budgets', 0)
            ->where('budgetSummary.total_count', 0)
        );
});
