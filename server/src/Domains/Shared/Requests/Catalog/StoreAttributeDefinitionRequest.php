<?php

declare(strict_types=1);

namespace Domains\Shared\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttributeDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code'          => ['required', 'string', 'max:100', Rule::unique('attribute_definitions', 'code')],
            'name'          => ['required', 'array'],
            'name.es'       => ['required', 'string', 'max:100'],
            'type'          => ['required', 'string', Rule::in(['text', 'number', 'boolean', 'select', 'multiselect'])],
            'options'       => ['nullable', 'array'],
            'is_variant'    => ['boolean'],
            'is_filterable' => ['boolean'],
            'sort_order'    => ['integer', 'min:0'],
        ];
    }
}
