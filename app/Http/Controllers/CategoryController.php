<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function store(CategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $request->user()->categories()->create($request->categoryAttributes());

        return $this->redirectToTransactions($request, 'success', 'Saját kategória létrehozva.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $category->update($request->categoryAttributes());

        return $this->redirectToTransactions($request, 'success', 'Saját kategória frissítve.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if (
            $category->transactions()->exists()
            || $category->budgets()->exists()
            || $category->recurringTransactions()->exists()
        ) {
            return $this->redirectToTransactions(
                $request,
                'error',
                'A kategória nem törölhető, mert már tartoznak hozzá tranzakciók, költségkeretek vagy ismétlődő tételek.',
            );
        }

        $category->delete();

        return $this->redirectToTransactions($request, 'success', 'Saját kategória törölve.');
    }
}
