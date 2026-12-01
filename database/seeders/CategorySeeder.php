<?php

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'name' => 'Fizetés',
                'type' => TransactionType::Income,
                'color' => '#10b981',
            ],
            [
                'name' => 'Lakhatás',
                'type' => TransactionType::Expense,
                'color' => '#6366f1',
            ],
            [
                'name' => 'Élelmiszer',
                'type' => TransactionType::Expense,
                'color' => '#f59e0b',
            ],
            [
                'name' => 'Közlekedés',
                'type' => TransactionType::Expense,
                'color' => '#3b82f6',
            ],
            [
                'name' => 'Szórakozás',
                'type' => TransactionType::Expense,
                'color' => '#ec4899',
            ],
            [
                'name' => 'Rezsi',
                'type' => TransactionType::Expense,
                'color' => '#ef4444',
            ],
        ];

        foreach ($defaults as $category) {
            Category::query()->firstOrCreate(
                [
                    'user_id' => null,
                    'name' => $category['name'],
                    'type' => $category['type'],
                ],
                [
                    'color' => $category['color'],
                ],
            );
        }
    }
}
