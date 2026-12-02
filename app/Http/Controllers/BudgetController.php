<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetStatusService;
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

        $expenseCategories = Category::availableFor($user)
            ->ofType(TransactionType::Expense)
            ->orderBy('name')
            ->get(['id', 'user_id', 'name', 'color'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'color' => $category->color,
                'is_global' => $category->isGlobal(),
            ])
            ->all();

        return Inertia::render('Budgets/Index', [
            'selectedMonth' => $month,
            'monthMeta' => $monthMeta,
            'budgets' => $budgets->all(),
            'budgetSummary' => $budgetSummary,
            'expenseCategories' => $expenseCategories,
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
