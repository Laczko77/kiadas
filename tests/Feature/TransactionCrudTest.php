<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('transactions index only displays authenticated users transactions and supports combined filters', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $food = Category::factory()->expense()->create(['name' => 'Élelmiszer']);
    $transport = Category::factory()->expense()->create(['name' => 'Közlekedés']);
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);

    $matchingTx = Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 450000,
        'date' => '2026-11-15',
        'description' => 'Bevásárlás',
    ]);

    // Excluded by date range
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'date' => '2026-10-15',
    ]);

    // Excluded by category
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $transport->id,
        'type' => TransactionType::Expense,
        'date' => '2026-11-16',
    ]);

    // Excluded by type
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'date' => '2026-11-10',
    ]);

    // Excluded by user ownership
    Transaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'date' => '2026-11-15',
    ]);

    $this->actingAs($user)
        ->get("/transactions?date_from=2026-11-01&date_to=2026-11-30&type=expense&category_id={$food->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Index')
            ->has('transactions.data', 1)
            ->where('transactions.data.0.id', $matchingTx->id)
            ->where('transactions.data.0.amount_minor', 450000)
            ->where('transactions.data.0.amount_formatted', '4 500,00 Ft')
            ->where('filters.date_from', '2026-11-01')
            ->where('filters.date_to', '2026-11-30')
            ->where('filters.type', 'expense')
            ->where('filters.category_id', $food->id)
        );
});

test('transactions pagination preserves active filter query parameters', function () {
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create();

    Transaction::factory()->count(18)->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => TransactionType::Expense,
        'date' => '2026-11-10',
    ]);

    $this->actingAs($user)
        ->get('/transactions?type=expense&page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Index')
            ->has('transactions.data', 3)
            ->where('transactions.current_page', 2)
            ->where('transactions.links.1.url', fn (string $url) => str_contains($url, 'type=expense'))
        );
});

test('user can create, update, and delete own transactions with exact minor unit parsing', function () {
    $user = User::factory()->create();
    $expenseCategory = Category::factory()->expense()->create();
    $incomeCategory = Category::factory()->income()->create();

    // Create with comma decimal string
    $this->actingAs($user)
        ->post('/transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '1250,50',
            'date' => '2026-12-01',
            'description' => 'Ebéd',
        ])
        ->assertRedirect('/transactions');

    $transaction = Transaction::where('user_id', $user->id)->firstOrFail();

    expect($transaction->amount_minor)->toBe(125050)
        ->and($transaction->type)->toBe(TransactionType::Expense)
        ->and($transaction->date->toDateString())->toBe('2026-12-01')
        ->and($transaction->description)->toBe('Ebéd');

    // Update to income
    $this->actingAs($user)
        ->from('/transactions?type=income')
        ->put("/transactions/{$transaction->id}", [
            'type' => 'income',
            'category_id' => $incomeCategory->id,
            'amount' => '19.99',
            'date' => '2026-12-02',
            'description' => 'Visszatérítés',
        ])
        ->assertRedirect('/transactions?type=income');

    $transaction->refresh();

    expect($transaction->amount_minor)->toBe(1999)
        ->and($transaction->type)->toBe(TransactionType::Income)
        ->and($transaction->category_id)->toBe($incomeCategory->id)
        ->and($transaction->description)->toBe('Visszatérítés');

    // Delete preserves active filter referer
    $this->actingAs($user)
        ->from('/transactions?type=income')
        ->delete("/transactions/{$transaction->id}")
        ->assertRedirect('/transactions?type=income');

    $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
});

test('transaction validation rejects mismatched category type, inaccessible category, and invalid amounts', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $incomeCategory = Category::factory()->income()->create();
    $otherUsersCategory = Category::factory()->expense()->forUser($otherUser)->create();

    // Category type mismatch
    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions', [
            'type' => 'expense',
            'category_id' => $incomeCategory->id,
            'amount' => '5000',
            'date' => '2026-12-01',
        ])
        ->assertSessionHasErrors('category_id');

    // Other user's custom category
    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions', [
            'type' => 'expense',
            'category_id' => $otherUsersCategory->id,
            'amount' => '5000',
            'date' => '2026-12-01',
        ])
        ->assertSessionHasErrors('category_id');

    // Zero or negative amount and >2 decimals
    $expenseCategory = Category::factory()->expense()->create();

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '0',
            'date' => '2026-12-01',
        ])
        ->assertSessionHasErrors('amount');

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '12.345',
            'date' => '2026-12-01',
        ])
        ->assertSessionHasErrors('amount');
});
