<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionCsvImportRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Válassz ki egy .csv fájlt a feltöltéshez.',
            'file.file' => 'Érvénytelen fájlfeltöltés.',
            'file.mimes' => 'Csak .csv (vagy szöveges CSV) fájl tölthető fel.',
            'file.max' => 'A CSV fájl mérete legfeljebb 5 MB lehet.',
        ];
    }
}
