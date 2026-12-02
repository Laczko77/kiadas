<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringTransactionRequest;
use App\Models\RecurringTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecurringTransactionController extends Controller
{
    public function store(RecurringTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', RecurringTransaction::class);

        $request->user()->recurringTransactions()->create($request->recurringAttributes());

        return $this->redirectToBudgets($request, 'Ismétlődő tétel sikeresen létrehozva.');
    }

    public function update(RecurringTransactionRequest $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('update', $recurringTransaction);

        $recurringTransaction->update($request->recurringAttributes());

        return $this->redirectToBudgets($request, 'Ismétlődő tétel sikeresen frissítve.');
    }

    public function toggle(Request $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('update', $recurringTransaction);

        $recurringTransaction->update([
            'is_active' => ! $recurringTransaction->is_active,
        ]);

        $message = $recurringTransaction->is_active
            ? 'Ismétlődő tétel aktiválva.'
            : 'Ismétlődő tétel szüneteltetve.';

        return $this->redirectToBudgets($request, $message);
    }

    public function destroy(Request $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        Gate::authorize('delete', $recurringTransaction);

        $recurringTransaction->delete();

        return $this->redirectToBudgets($request, 'Ismétlődő tétel sikeresen törölve.');
    }

    private function redirectToBudgets(Request $request, string $message): RedirectResponse
    {
        return str_contains((string) $request->headers->get('referer'), '/budgets')
            ? back()->with('success', $message)
            : to_route('budgets.index')->with('success', $message);
    }
}
