<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Rules\PositiveMoney;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecurringTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('description'))) {
            $this->merge([
                'description' => trim($this->input('description')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'category_id' => ['required', 'integer'],
            'amount' => ['required', new PositiveMoney('összeg')],
            'description' => ['required', 'string', 'max:255'],
            'day_of_month' => ['required', 'integer', 'between:1,28'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'A tétel típusa kötelező.',
            'type.enum' => 'Érvénytelen tranzakciótípus.',
            'category_id.required' => 'A kategória kiválasztása kötelező.',
            'category_id.integer' => 'Érvénytelen kategória.',
            'amount.required' => 'Az összeg megadása kötelező.',
            'description.required' => 'A megnevezés megadása kötelező.',
            'description.max' => 'A megnevezés legfeljebb 255 karakter lehet.',
            'day_of_month.required' => 'A hónap napjának megadása kötelező.',
            'day_of_month.integer' => 'A hónap napja egész szám legyen.',
            'day_of_month.between' => 'A hónap napja 1 és 28 között lehet.',
            'is_active.boolean' => 'Az aktív állapot értéke érvénytelen.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['category_id', 'type'])) {
                    return;
                }

                $category = Category::availableFor($this->user())
                    ->find($this->integer('category_id'));

                if (! $category) {
                    $validator->errors()->add(
                        'category_id',
                        'A kiválasztott kategória nem létezik vagy nem használható.',
                    );

                    return;
                }

                if ($category->type->value !== $this->string('type')->toString()) {
                    $validator->errors()->add(
                        'category_id',
                        'A kiválasztott kategória típusa nem egyezik meg a tétel típusával.',
                    );
                }
            },
        ];
    }

    /**
     * @return array{
     *     category_id: int,
     *     type: string,
     *     amount_minor: int,
     *     description: string,
     *     day_of_month: int,
     *     is_active: bool,
     * }
     */
    public function recurringAttributes(): array
    {
        $rawAmount = $this->input('amount');
        $amountMinor = Money::parseMajorToMinor(is_int($rawAmount) ? $rawAmount : (string) $rawAmount);

        return [
            'category_id' => $this->integer('category_id'),
            'type' => $this->string('type')->toString(),
            'amount_minor' => $amountMinor,
            'description' => trim($this->string('description')->toString()),
            'day_of_month' => $this->integer('day_of_month'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ];
    }
}
