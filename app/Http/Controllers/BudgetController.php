<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Services\BudgetStatusService;
use App\Support\Money;
use App\Support\MonthPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetStatusService $budgetStatusService): Response
    {
        $user = $request->user();
        $month = MonthPeriod::resolve($request->query('month'));
        $monthMeta = MonthPeriod::metadata($month);

        $budgets = $budgetStatusService->forUserAndMonth($user, $month);
        $budgetSummary = $budgetStatusService->summarize($budgets);

        $categories = Category::availableFor($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'user_id', 'name', 'type', 'color'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'color' => $category->color,
                'is_global' => $category->isGlobal(),
            ]);

        $expenseCategories = $categories
            ->where('type', TransactionType::Expense->value)
            ->values()
            ->all();

        $recurringTransactions = RecurringTransaction::query()
            ->forUser($user)
            ->with('category:id,user_id,name,type,color')
            ->orderByDesc('is_active')
            ->orderBy('day_of_month')
            ->orderBy('description')
            ->get()
            ->map(fn (RecurringTransaction $item): array => [
                'id' => $item->id,
                'category_id' => $item->category_id,
                'type' => $item->type->value,
                'type_label' => $item->type->label(),
                'amount_minor' => $item->amount_minor,
                'amount_formatted' => Money::formatMinor($item->amount_minor),
                'amount_decimal' => Money::minorToDecimal($item->amount_minor),
                'description' => $item->description,
                'day_of_month' => $item->day_of_month,
                'last_run_at' => $item->last_run_at?->toDateString(),
                'is_active' => $item->is_active,
                'category' => $item->category ? [
                    'id' => $item->category->id,
                    'name' => $item->category->name,
                    'type' => $item->category->type->value,
                    'color' => $item->category->color,
                    'is_global' => $item->category->isGlobal(),
                ] : null,
            ])
            ->all();

        return Inertia::render('Budgets/Index', [
            'selectedMonth' => $month,
            'monthMeta' => $monthMeta,
            'budgets' => $budgets->all(),
            'budgetSummary' => $budgetSummary,
            'expenseCategories' => $expenseCategories,
            'categories' => $categories->all(),
            'recurringTransactions' => $recurringTransactions,
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        Gate::authorize('create', Budget::class);

        $budget = $request->user()->budgets()->create($request->budgetAttributes());

        return to_route('budgets.index', ['month' => $budget->month])
            ->with('success', 'Költségkeret sikeresen létrehozva.');
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        Gate::authorize('update', $budget);

        $budget->update($request->budgetAttributes());

        return to_route('budgets.index', ['month' => $budget->month])
            ->with('success', 'Költségkeret sikeresen frissítve.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $month = $budget->month;
        $budget->delete();

        return to_route('budgets.index', ['month' => $month])
            ->with('success', 'Költségkeret sikeresen törölve.');
    }
}
