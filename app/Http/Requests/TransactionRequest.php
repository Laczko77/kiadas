<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class TransactionRequest extends FormRequest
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
            'type' => ['required', Rule::enum(TransactionType::class)],
            'category_id' => ['required', 'integer'],
            'amount' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) && ! is_int($value)) {
                        $fail('Az összeg formátuma érvénytelen.');

                        return;
                    }

                    try {
                        $minor = Money::parseMajorToMinor($value);
                    } catch (InvalidArgumentException $exception) {
                        $fail($exception->getMessage());

                        return;
                    }

                    if ($minor <= 0) {
                        $fail('Az összegnek 0-nál nagyobbnak kell lennie.');
                    }
                },
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'A tranzakció típusa kötelező.',
            'type.enum' => 'Érvénytelen tranzakciótípus.',
            'category_id.required' => 'A kategória kiválasztása kötelező.',
            'category_id.integer' => 'Érvénytelen kategória.',
            'amount.required' => 'Az összeg megadása kötelező.',
            'date.required' => 'A dátum megadása kötelező.',
            'date.date_format' => 'A dátum formátuma ÉÉÉÉ-HH-NN legyen.',
            'description.max' => 'A megjegyzés legfeljebb 255 karakter lehet.',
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
                        'A kiválasztott kategória típusa nem egyezik meg a tranzakció típusával.',
                    );
                }
            },
        ];
    }

    /**
     * @return array{category_id: int, type: string, amount_minor: int, date: string, description: ?string}
     */
    public function transactionAttributes(): array
    {
        $rawAmount = $this->input('amount');
        $amountMinor = Money::parseMajorToMinor(is_int($rawAmount) ? $rawAmount : (string) $rawAmount);

        $description = $this->input('description');
        $trimmedDescription = is_string($description) ? trim($description) : null;

        return [
            'category_id' => $this->integer('category_id'),
            'type' => $this->string('type')->toString(),
            'amount_minor' => $amountMinor,
            'date' => $this->string('date')->toString(),
            'description' => $trimmedDescription !== '' ? $trimmedDescription : null,
        ];
    }
}
