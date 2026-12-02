<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionCsvImportRequest;
use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionCsvService;
use App\Services\TransactionQueryService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(Request $request, TransactionQueryService $queryService): Response
    {
        $user = $request->user();
        $filters = $queryService->sanitizeFilters(
            $request->only(['date_from', 'date_to', 'category_id', 'type']),
        );

        $transactions = $queryService->filteredQuery($user, $filters)
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'category_id' => $transaction->category_id,
                'type' => $transaction->type->value,
                'type_label' => $transaction->type->label(),
                'amount_minor' => $transaction->amount_minor,
                'amount_formatted' => Money::formatMinor($transaction->amount_minor),
                'amount_decimal' => Money::minorToDecimal($transaction->amount_minor),
                'date' => $transaction->date->toDateString(),
                'description' => $transaction->description,
                'category' => $transaction->category ? [
                    'id' => $transaction->category->id,
                    'name' => $transaction->category->name,
                    'type' => $transaction->category->type->value,
                    'color' => $transaction->category->color,
                    'is_global' => $transaction->category->isGlobal(),
                ] : null,
            ]);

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

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $request->user()->transactions()->create($request->transactionAttributes());

        return $this->redirectToTransactions($request, 'success', 'Tranzakció sikeresen rögzítve.');
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $transaction->update($request->transactionAttributes());

        return $this->redirectToTransactions($request, 'success', 'Tranzakció sikeresen frissítve.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return $this->redirectToTransactions($request, 'success', 'Tranzakció sikeresen törölve.');
    }

    public function export(
        Request $request,
        TransactionQueryService $queryService,
        TransactionCsvService $csvService,
    ): StreamedResponse {
        Gate::authorize('viewAny', Transaction::class);

        $filters = $queryService->sanitizeFilters(
            $request->only(['date_from', 'date_to', 'category_id', 'type']),
        );

        return $csvService->streamExport($request->user(), $filters);
    }

    public function import(
        TransactionCsvImportRequest $request,
        TransactionCsvService $csvService,
    ): RedirectResponse {
        Gate::authorize('create', Transaction::class);

        $importedCount = $csvService->importFromFile(
            $request->user(),
            $request->file('file'),
        );

        return $this->redirectToTransactions(
            $request,
            'success',
            "Sikeresen importálva {$importedCount} tranzakció.",
        );
    }
}
