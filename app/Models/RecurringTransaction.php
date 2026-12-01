<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\TransactionType;
use App\Support\Money;
use Carbon\CarbonInterface;
use Database\Factories\RecurringTransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringTransaction extends Model
{
    /** @use HasFactory<RecurringTransactionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'amount_minor',
        'description',
        'day_of_month',
        'last_run_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount_minor' => 'integer',
            'day_of_month' => 'integer',
            'last_run_at' => DateOnly::class,
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function money(): Money
    {
        return Money::fromMinor($this->amount_minor);
    }

    /**
     * @param  Builder<RecurringTransaction>  $query
     * @return Builder<RecurringTransaction>
     */
    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /**
     * @param  Builder<RecurringTransaction>  $query
     * @return Builder<RecurringTransaction>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<RecurringTransaction>  $query
     * @return Builder<RecurringTransaction>
     */
    public function scopeDueOn(Builder $query, CarbonInterface $date): Builder
    {
        $monthStart = $date->copy()->startOfMonth()->toDateString();

        return $query
            ->where('is_active', true)
            ->where('day_of_month', $date->day)
            ->where(function (Builder $builder) use ($monthStart): void {
                $builder->whereNull('last_run_at')
                    ->orWhere('last_run_at', '<', $monthStart);
            });
    }
}
