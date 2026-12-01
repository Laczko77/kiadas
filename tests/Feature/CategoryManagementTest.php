<?php

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

test('user can create, update, and delete unused custom categories', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/categories', [
            'name' => 'Egészség',
            'type' => 'expense',
            'color' => '#14B8A6',
        ])
        ->assertRedirect('/transactions');

    $category = Category::where('user_id', $user->id)->firstOrFail();

    expect($category->name)->toBe('Egészség')
        ->and($category->type)->toBe(TransactionType::Expense)
        ->and($category->color)->toBe('#14b8a6');

    $this->actingAs($user)
        ->put("/categories/{$category->id}", [
            'name' => 'Gyógyszertár',
            'type' => 'expense',
            'color' => '#0d9488',
        ])
        ->assertRedirect('/transactions');

    expect($category->fresh()->name)->toBe('Gyógyszertár');

    $this->actingAs($user)
        ->delete("/categories/{$category->id}")
        ->assertRedirect('/transactions');

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

test('global categories cannot be modified or deleted by users', function () {
    $user = User::factory()->create();
    $globalCategory = Category::factory()->expense()->create(['user_id' => null, 'name' => 'Lakhatás']);

    $this->actingAs($user)
        ->put("/categories/{$globalCategory->id}", [
            'name' => 'Módosított',
            'type' => 'expense',
            'color' => '#000000',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete("/categories/{$globalCategory->id}")
        ->assertForbidden();

    expect($globalCategory->fresh()->name)->toBe('Lakhatás');
});

test('custom category in use cannot be deleted or have its type changed', function () {
    $user = User::factory()->create();
    $category = Category::factory()->expense()->forUser($user)->create(['name' => 'Hobbi']);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'type' => TransactionType::Expense,
    ]);

    $this->actingAs($user)
        ->from('/transactions')
        ->put("/categories/{$category->id}", [
            'name' => 'Hobbi',
            'type' => 'income',
            'color' => '#3b82f6',
        ])
        ->assertSessionHasErrors('type');

    $this->actingAs($user)
        ->from('/transactions')
        ->delete("/categories/{$category->id}")
        ->assertRedirect('/transactions')
        ->assertSessionHas('error');

    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});

test('category validation rejects invalid hex color and duplicate names in same type', function () {
    $user = User::factory()->create();
    Category::factory()->expense()->create(['user_id' => null, 'name' => 'Élelmiszer']);

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/categories', [
            'name' => 'élelmiszer',
            'type' => 'expense',
            'color' => '#ef4444',
        ])
        ->assertSessionHasErrors('name');

    $this->actingAs($user)
        ->from('/transactions')
        ->post('/categories', [
            'name' => 'Sport',
            'type' => 'expense',
            'color' => 'red',
        ])
        ->assertSessionHasErrors('color');
});
