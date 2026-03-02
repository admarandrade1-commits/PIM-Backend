<?php

declare(strict_types=1);

namespace Domains\Shared\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttributeDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['sometimes', 'array'],
            'name.es'       => ['required_with:name', 'string', 'max:100'],
            'type'          => ['sometimes', 'string', Rule::in(['text', 'number', 'boolean', 'select', 'multiselect'])],
            'options'       => ['nullable', 'array'],
            'is_variant'    => ['sometimes', 'boolean'],
            'is_filterable' => ['sometimes', 'boolean'],
            'sort_order'    => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
