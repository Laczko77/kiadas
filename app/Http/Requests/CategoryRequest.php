<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'A kategória neve kötelező.',
            'name.max' => 'A kategória neve legfeljebb 100 karakter lehet.',
            'type.required' => 'A kategória típusa kötelező.',
            'type.enum' => 'Érvénytelen kategóriatípus.',
            'color.required' => 'A színkód megadása kötelező.',
            'color.regex' => 'A színkód #RRGGBB hex formátumú legyen (pl. #ef4444).',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['name', 'type'])) {
                    return;
                }

                /** @var Category|null $existingCategory */
                $existingCategory = $this->route('category');
                $name = trim($this->string('name')->toString());
                $type = $this->string('type')->toString();

                if (
                    $existingCategory !== null
                    && $existingCategory->type->value !== $type
                    && ($existingCategory->transactions()->exists() || $existingCategory->recurringTransactions()->exists())
                ) {
                    $validator->errors()->add(
                        'type',
                        'A kategória típusa nem módosítható, amíg tartoznak hozzá tételek.',
                    );

                    return;
                }

                $normalizedName = mb_strtolower($name);

                $hasDuplicate = Category::availableFor($this->user())
                    ->ofType($type)
                    ->when(
                        $existingCategory !== null,
                        fn ($query) => $query->where('id', '!=', $existingCategory->id),
                    )
                    ->get(['id', 'name'])
                    ->contains(
                        fn (Category $category): bool => mb_strtolower($category->name) === $normalizedName,
                    );

                if ($hasDuplicate) {
                    $validator->errors()->add(
                        'name',
                        'Már létezik ilyen nevű kategória ebben a típusban.',
                    );
                }
            },
        ];
    }

    /**
     * @return array{name: string, type: string, color: string}
     */
    public function categoryAttributes(): array
    {
        return [
            'name' => trim($this->string('name')->toString()),
            'type' => $this->string('type')->toString(),
            'color' => strtolower($this->string('color')->toString()),
        ];
    }
}
