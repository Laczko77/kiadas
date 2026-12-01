<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringTransaction>
 */
class RecurringTransactionFactory extends Factory
{
    protected $model = RecurringTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory()->expense(),
            'type' => TransactionType::Expense,
            'amount_minor' => fake()->numberBetween(500000, 18000000),
            'description' => fake()->words(3, true),
            'day_of_month' => fake()->numberBetween(1, 28),
            'last_run_at' => null,
            'is_active' => true,
        ];
    }
}
