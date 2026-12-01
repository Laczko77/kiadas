<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

        if ($filters['date_from'] !== null) {
            $query->where('date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->where('date', '<=', $filters['date_to']);
        }

        if ($filters['category_id'] !== null) {
            $query->where('category_id', $filters['category_id']);
        }

        if ($filters['type'] !== null) {
            $query->where('type', $filters['type']);
        }

        return $query->orderByDesc('date')->orderByDesc('id');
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
