<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['user_id', 'type', 'date'], 'idx_transactions_user_type_date');
            $table->index('category_id', 'idx_transactions_category');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->index(['user_id', 'month'], 'idx_budgets_user_month');
        });

        Schema::table('recurring_transactions', function (Blueprint $table) {
            $table->index(['user_id', 'is_active', 'day_of_month'], 'idx_recurring_user_active_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('idx_transactions_user_type_date');
            $table->dropIndex('idx_transactions_category');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropIndex('idx_budgets_user_month');
        });

        Schema::table('recurring_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_recurring_user_active_day');
        });
    }
};
