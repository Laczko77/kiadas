<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('expenses:process-recurring creates due transactions idempotently across days and months', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $housing = Category::factory()->expense()->create(['name' => 'Lakhatás']);
    $salary = Category::factory()->income()->create(['name' => 'Fizetés']);

    $dueRent = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $housing->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 18000000,
        'description' => 'Havi albérlet',
        'day_of_month' => 5,
        'last_run_at' => null,
        'is_active' => true,
    ]);

    $otherUsersSalary = RecurringTransaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $salary->id,
        'type' => TransactionType::Income,
        'amount_minor' => 45000000,
        'description' => 'Munkabér',
        'day_of_month' => 5,
        'last_run_at' => '2026-11-05',
        'is_active' => true,
    ]);

    $inactiveItem = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $housing->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 500000,
        'description' => 'Szüneteltetett tétel',
        'day_of_month' => 5,
        'last_run_at' => null,
        'is_active' => false,
    ]);

    $differentDayItem = RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $housing->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 1000000,
        'description' => 'Másik napra ütemezett',
        'day_of_month' => 15,
        'last_run_at' => null,
        'is_active' => true,
    ]);

    try {
        Carbon::setTestNow(Carbon::parse('2026-12-05 08:00:00'));

        // First run on 2026-12-05 creates the two due items
        $this->artisan('expenses:process-recurring')->assertSuccessful();

        expect(Transaction::where('user_id', $user->id)->count())->toBe(1)
            ->and(Transaction::where('user_id', $otherUser->id)->count())->toBe(1);

        $createdTx = Transaction::where('user_id', $user->id)->firstOrFail();
        expect($createdTx->category_id)->toBe($housing->id)
            ->and($createdTx->type)->toBe(TransactionType::Expense)
            ->and($createdTx->amount_minor)->toBe(18000000)
            ->and($createdTx->description)->toBe('Havi albérlet')
            ->and($createdTx->date->toDateString())->toBe('2026-12-05');

        expect($dueRent->fresh()->last_run_at->toDateString())->toBe('2026-12-05')
            ->and($otherUsersSalary->fresh()->last_run_at->toDateString())->toBe('2026-12-05')
            ->and($inactiveItem->fresh()->last_run_at)->toBeNull()
            ->and($differentDayItem->fresh()->last_run_at)->toBeNull();

        // Second run on same day (2026-12-05) must NOT create duplicates
        $this->artisan('expenses:process-recurring')->assertSuccessful();

        expect(Transaction::where('user_id', $user->id)->count())->toBe(1)
            ->and(Transaction::where('user_id', $otherUser->id)->count())->toBe(1);

        // Next month same day (2027-01-05) runs again cleanly
        Carbon::setTestNow(Carbon::parse('2027-01-05 08:00:00'));
        $this->artisan('expenses:process-recurring')->assertSuccessful();

        expect(Transaction::where('user_id', $user->id)->count())->toBe(2)
            ->and(Transaction::where('user_id', $otherUser->id)->count())->toBe(2)
            ->and($dueRent->fresh()->last_run_at->toDateString())->toBe('2027-01-05')
            ->and($otherUsersSalary->fresh()->last_run_at->toDateString())->toBe('2027-01-05');
    } finally {
        Carbon::setTestNow();
    }
});

test('expenses:process-recurring command is scheduled daily', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'expenses:process-recurring'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 0 * * *');
});

test('user can create, update, toggle, and delete recurring transactions and view them on budgets page', function () {
    $user = User::factory()->create();
    $expenseCategory = Category::factory()->expense()->create(['name' => 'Rezsi', 'color' => '#ef4444']);
    $incomeCategory = Category::factory()->income()->create(['name' => 'Fizetés', 'color' => '#10b981']);

    $this->actingAs($user)
        ->from('/budgets')
        ->post('/recurring-transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '12500,50',
            'description' => 'Internet előfizetés',
            'day_of_month' => 15,
            'is_active' => true,
        ])
        ->assertRedirect('/budgets');

    $recurring = RecurringTransaction::where('user_id', $user->id)->firstOrFail();

    expect($recurring->amount_minor)->toBe(1250050)
        ->and($recurring->day_of_month)->toBe(15)
        ->and($recurring->is_active)->toBeTrue();

    // Toggle paused
    $this->actingAs($user)
        ->from('/budgets')
        ->patch("/recurring-transactions/{$recurring->id}/toggle")
        ->assertRedirect('/budgets');

    expect($recurring->fresh()->is_active)->toBeFalse();

    // Update recurring item to income
    $this->actingAs($user)
        ->from('/budgets')
        ->put("/recurring-transactions/{$recurring->id}", [
            'type' => 'income',
            'category_id' => $incomeCategory->id,
            'amount' => '485000',
            'description' => 'Havi munkabér',
            'day_of_month' => 1,
            'is_active' => true,
        ])
        ->assertRedirect('/budgets');

    expect($recurring->fresh()->type)->toBe(TransactionType::Income)
        ->and($recurring->fresh()->amount_minor)->toBe(48500000)
        ->and($recurring->fresh()->day_of_month)->toBe(1)
        ->and($recurring->fresh()->is_active)->toBeTrue();

    // Visible on budgets page
    $this->actingAs($user)
        ->get('/budgets')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Budgets/Index')
            ->has('recurringTransactions', 1)
            ->where('recurringTransactions.0.description', 'Havi munkabér')
            ->where('recurringTransactions.0.amount_formatted', '485 000,00 Ft')
            ->where('recurringTransactions.0.day_of_month', 1)
        );

    // Delete
    $this->actingAs($user)
        ->from('/budgets')
        ->delete("/recurring-transactions/{$recurring->id}")
        ->assertRedirect('/budgets');

    $this->assertDatabaseMissing('recurring_transactions', ['id' => $recurring->id]);
});

test('recurring transaction validation and policy authorization reject invalid inputs and unauthorized access', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $expenseCategory = Category::factory()->expense()->create();
    $incomeCategory = Category::factory()->income()->create();

    // day_of_month out of 1..28 bounds
    $this->actingAs($user)
        ->from('/budgets')
        ->post('/recurring-transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '5000',
            'description' => 'Teszt',
            'day_of_month' => 29,
        ])
        ->assertSessionHasErrors('day_of_month');

    $this->actingAs($user)
        ->from('/budgets')
        ->post('/recurring-transactions', [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '0',
            'description' => '   ',
            'day_of_month' => 0,
        ])
        ->assertSessionHasErrors(['amount', 'description', 'day_of_month']);

    // Category type mismatch
    $this->actingAs($user)
        ->from('/budgets')
        ->post('/recurring-transactions', [
            'type' => 'expense',
            'category_id' => $incomeCategory->id,
            'amount' => '5000',
            'description' => 'Teszt',
            'day_of_month' => 10,
        ])
        ->assertSessionHasErrors('category_id');

    $otherRecurring = RecurringTransaction::factory()->create([
        'user_id' => $otherUser->id,
        'category_id' => $expenseCategory->id,
    ]);

    $this->actingAs($user)
        ->put("/recurring-transactions/{$otherRecurring->id}", [
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => '5000',
            'description' => 'Módosítás',
            'day_of_month' => 10,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->patch("/recurring-transactions/{$otherRecurring->id}/toggle")
        ->assertForbidden();

    $this->actingAs($user)
        ->delete("/recurring-transactions/{$otherRecurring->id}")
        ->assertForbidden();
});

test('vercel cron endpoint requires configured bearer secret and processes due transactions idempotently', function () {
    $user = User::factory()->create();
    $housing = Category::factory()->expense()->create(['name' => 'Lakhatás']);

    RecurringTransaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $housing->id,
        'type' => TransactionType::Expense,
        'amount_minor' => 15000000,
        'description' => 'Havi albérlet',
        'day_of_month' => 5,
        'last_run_at' => null,
        'is_active' => true,
    ]);

    try {
        Carbon::setTestNow(Carbon::parse('2026-12-05 00:05:00'));

        config(['services.vercel.cron_secret' => null]);
        $this->getJson('/cron/process-recurring')->assertStatus(503);

        config(['services.vercel.cron_secret' => 'test-cron-secret']);
        $this->getJson('/cron/process-recurring')->assertUnauthorized();
        $this->withToken('wrong-secret')
            ->getJson('/cron/process-recurring')
            ->assertUnauthorized();

        $this->withToken('test-cron-secret')
            ->getJson('/cron/process-recurring')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'processed' => 1,
            ]);

        $this->withToken('test-cron-secret')
            ->getJson('/cron/process-recurring')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'processed' => 0,
            ]);

        expect(Transaction::where('user_id', $user->id)->count())->toBe(1);
    } finally {
        Carbon::setTestNow();
    }
});
