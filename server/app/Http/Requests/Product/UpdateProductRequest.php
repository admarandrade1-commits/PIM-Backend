<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'                     => ['sometimes', 'string', 'in:draft,active,archived'],
            'pricing_mode'               => ['sometimes', 'string', 'in:auto,manual'],
            'attributes'                 => ['sometimes', 'array'],
            'descriptions'               => ['sometimes', 'array'],
            'descriptions.*.title'       => ['sometimes', 'string', 'max:500'],
            'descriptions.*.description' => ['sometimes', 'nullable', 'string'],
            'winner_supplier_name'        => ['sometimes', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in'       => 'El estado debe ser: draft, active o archived.',
            'pricing_mode.in' => 'El modo de precio debe ser: auto o manual.',
        ];
    }
}
