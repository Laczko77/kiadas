<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionQueryService
{
    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array{date_from: ?string, date_to: ?string, category_id: ?int, type: ?string}
     */
    public function sanitizeFilters(array $rawFilters): array
    {
        $dateFrom = $this->normalizeDate($rawFilters['date_from'] ?? null);
        $dateTo = $this->normalizeDate($rawFilters['date_to'] ?? null);

        $rawCategoryId = $rawFilters['category_id'] ?? null;
        $categoryId = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0
            ? (int) $rawCategoryId
            : null;

        $rawType = $rawFilters['type'] ?? null;
        $type = is_string($rawType) && in_array($rawType, TransactionType::values(), true)
            ? $rawType
            : null;

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category_id' => $categoryId,
            'type' => $type,
        ];
    }

    /**
     * @param  array{date_from: ?string, date_to: ?string, category_id: ?int, type: ?string}  $filters
     * @return Builder<Transaction>
     */
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = Transaction::query()
            ->forUser($user)
            ->with('category:id,user_id,name,type,color');

        $this->applyFilters($query, $filters);

        return $query->orderByDesc('date')->orderByDesc('id');
    }

    /**
     * Single-query base builder for streaming CSV exports without N+1 relation loads.
     *
     * @param  array{date_from: ?string, date_to: ?string, category_id: ?int, type: ?string}  $filters
     */
    public function filteredExportQuery(User $user, array $filters): QueryBuilder
    {
        $query = DB::table('transactions')
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->select([
                'transactions.date',
                'transactions.type',
                'transactions.amount_minor',
                'transactions.description',
                'categories.name as category_name',
            ])
            ->where('transactions.user_id', $user->id);

        $this->applyFilters($query, $filters, 'transactions.');

        return $query->orderByDesc('transactions.date')->orderByDesc('transactions.id');
    }

    /**
     * @param  Builder<Transaction>|QueryBuilder  $query
     * @param  array{date_from: ?string, date_to: ?string, category_id: ?int, type: ?string}  $filters
     */
    private function applyFilters(Builder|QueryBuilder $query, array $filters, string $prefix = ''): void
    {
        if ($filters['date_from'] !== null) {
            $query->where("{$prefix}date", '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->where("{$prefix}date", '<=', $filters['date_to']);
        }

        if ($filters['category_id'] !== null) {
            $query->where("{$prefix}category_id", $filters['category_id']);
        }

        if ($filters['type'] !== null) {
            $query->where("{$prefix}type", $filters['type']);
        }
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', trim($value));

            return $parsed !== false && $parsed->format('Y-m-d') === trim($value)
                ? $parsed->toDateString()
                : null;
        } catch (Throwable) {
            return null;
        }
    }
}
