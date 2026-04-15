<?php

declare(strict_types=1);

namespace Domains\Shared\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UpdateProductRequest',
    properties: [
        new OA\Property(property: 'status', type: 'string', enum: ['draft', 'active', 'inactive']),
        new OA\Property(property: 'pricing_mode', type: 'string', enum: ['auto', 'manual']),
        new OA\Property(property: 'attributes', type: 'object'),
        new OA\Property(property: 'descriptions', type: 'object'),
        new OA\Property(property: 'winner_supplier_name', type: 'string'),
        new OA\Property(property: 'cost_price', type: 'number', format: 'float'),
        new OA\Property(property: 'sale_price', type: 'number', format: 'float'),
    ]
)]
class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', 'in:draft,active,inactive'],
            'pricing_mode' => ['sometimes', 'string', 'in:auto,manual'],
            'attributes' => ['sometimes', 'array'],
            'descriptions' => ['sometimes', 'array'],
            'descriptions.*.title' => ['sometimes', 'string', 'max:500'],
            'descriptions.*.description' => ['sometimes', 'nullable', 'string'],
            'winner_supplier_name' => ['sometimes', 'string', 'max:255'],
            'cost_price' => ['sometimes', 'numeric', 'min:0'],
            'sale_price' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'El estado debe ser: draft, active o inactive.',
            'pricing_mode.in' => 'El modo de precio debe ser: auto o manual.',
        ];
    }
}
