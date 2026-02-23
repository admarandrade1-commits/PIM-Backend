<?php

declare(strict_types=1);

namespace App\Http\Requests\Import;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filename'               => ['required', 'string'],
            'supplier_id'            => ['required', 'integer', 'exists:suppliers,id'],
            'mappings'               => ['required', 'array', 'min:1'],
            'mappings.*.sourceField' => ['required', 'string'],
            'mappings.*.targetField' => ['required', 'string'],
            'locale'                 => ['sometimes', 'string', 'in:es,en,fr'],
        ];
    }
}
