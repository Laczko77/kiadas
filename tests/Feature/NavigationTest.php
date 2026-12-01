<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated users can open all main navigation pages', function (string $uri, string $component) {
    $user = User::factory()->create([
        'name' => 'Demo User',
        'email' => 'demo@expenses.test',
    ]);

    $this->actingAs($user)
        ->get($uri)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user.id', $user->id)
            ->where('auth.user.name', 'Demo User')
            ->where('auth.user.email', 'demo@expenses.test')
        );
})->with([
    'dashboard' => ['/dashboard', 'Dashboard/Index'],
    'transactions' => ['/transactions', 'Transactions/Index'],
    'budgets' => ['/budgets', 'Budgets/Index'],
]);
