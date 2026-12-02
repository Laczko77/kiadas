<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Support\Money;
use App\Support\MonthPeriod;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer'],
            'month' => ['required', 'string', 'regex:'.MonthPeriod::REGEX],
            'limit' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) && ! is_int($value)) {
                        $fail('A keretösszeg formátuma érvénytelen.');

                        return;
                    }

                    try {
                        $minor = Money::parseMajorToMinor($value);
                    } catch (InvalidArgumentException $exception) {
                        $fail($exception->getMessage());

                        return;
                    }

                    if ($minor <= 0) {
                        $fail('A havi keretösszegnek 0-nál nagyobbnak kell lennie.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'A kategória kiválasztása kötelező.',
            'category_id.integer' => 'Érvénytelen kategória.',
            'month.required' => 'A hónap megadása kötelező.',
            'month.regex' => 'A hónap formátuma ÉÉÉÉ-HH legyen.',
            'limit.required' => 'A havi keretösszeg megadása kötelező.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['category_id', 'month'])) {
                    return;
                }

                $user = $this->user();
                $categoryId = $this->integer('category_id');
                $month = $this->string('month')->toString();

                $category = Category::availableFor($user)->find($categoryId);

                if (! $category) {
                    $validator->errors()->add(
                        'category_id',
                        'A kiválasztott kategória nem létezik vagy nem használható.',
                    );

                    return;
                }

                if ($category->type !== TransactionType::Expense) {
                    $validator->errors()->add(
                        'category_id',
                        'Költségkeret csak kiadás típusú kategóriához állítható be.',
                    );

                    return;
                }

                /** @var Budget|null $existingBudget */
                $existingBudget = $this->route('budget');

                $duplicateExists = Budget::query()
                    ->forUser($user)
                    ->forMonth($month)
                    ->where('category_id', $categoryId)
                    ->when(
                        $existingBudget !== null,
                        fn ($query) => $query->where('id', '!=', $existingBudget->id),
                    )
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add(
                        'category_id',
                        'Ehhez a kategóriához ebben a hónapban már létezik költségkeret.',
                    );
                }
            },
        ];
    }

    /**
     * @return array{category_id: int, month: string, limit_minor: int}
     */
    public function budgetAttributes(): array
    {
        $rawLimit = $this->input('limit');
        $limitMinor = Money::parseMajorToMinor(is_int($rawLimit) ? $rawLimit : (string) $rawLimit);

        return [
            'category_id' => $this->integer('category_id'),
            'month' => $this->string('month')->toString(),
            'limit_minor' => $limitMinor,
        ];
    }
}
