<?php

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('users can only manage their own transactions, budgets, and recurring items via policies', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $category = Category::factory()->expense()->create();

    $transaction = Transaction::factory()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
    ]);

    $budget = Budget::factory()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
    ]);

    $recurring = RecurringTransaction::factory()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
    ]);

    foreach ([$transaction, $budget, $recurring] as $record) {
        expect(Gate::forUser($owner)->allows('view', $record))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('update', $record))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('delete', $record))->toBeTrue()
            ->and(Gate::forUser($otherUser)->allows('view', $record))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('update', $record))->toBeFalse()
            ->and(Gate::forUser($otherUser)->allows('delete', $record))->toBeFalse();
    }
});

test('category policy permits viewing global categories while protecting updates and deletions', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $globalCategory = Category::factory()->expense()->create(['user_id' => null]);
    $ownCategory = Category::factory()->expense()->forUser($owner)->create();

    expect(Gate::forUser($owner)->allows('view', $globalCategory))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $globalCategory))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('delete', $globalCategory))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $ownCategory))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $ownCategory))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $ownCategory))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $ownCategory))->toBeFalse()
        ->and(Gate::forUser($otherUser)->allows('update', $ownCategory))->toBeFalse()
        ->and(Gate::forUser($otherUser)->allows('delete', $ownCategory))->toBeFalse();
});

test('http endpoints return 403 when trying to modify or delete another users transaction or category', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $expenseCategory = Category::factory()->expense()->create();
    $ownCategory = Category::factory()->expense()->forUser($owner)->create();

    $transaction = Transaction::factory()->create([
        'user_id' => $owner->id,
        'category_id' => $expenseCategory->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 500000,
    ]);

    $this->actingAs($attacker)
        ->put("/transactions/{$transaction->id}", [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '100.00',
            'date' => '2026-12-01',
            'description' => 'Feltörési kísérlet',
        ])
        ->assertForbidden();

    $this->actingAs($attacker)
        ->delete("/transactions/{$transaction->id}")
        ->assertForbidden();

    $this->actingAs($attacker)
        ->put("/categories/{$ownCategory->id}", [
            'name' => 'Átírt',
            'type' => 'expense',
            'color' => '#111111',
        ])
        ->assertForbidden();

    $this->actingAs($attacker)
        ->delete("/categories/{$ownCategory->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'amount_minor' => 500000,
    ]);
});
