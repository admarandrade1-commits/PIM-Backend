<?php

declare(strict_types=1);

namespace Domains\Shared\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ConfirmGroupingRequest',
    required: ['target_product_id', 'source_product_ids', 'group_name', 'variant_options'],
    properties: [
        new OA\Property(property: 'target_product_id', type: 'integer'),
        new OA\Property(property: 'source_product_ids', type: 'array', items: new OA\Items(type: 'integer')),
        new OA\Property(property: 'group_name', type: 'string', maxLength: 500),
        new OA\Property(
            property: 'variant_options',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(type: 'object'),
            description: 'Map of variant_id => options object'
        ),
    ]
)]
class ConfirmGroupingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'target_product_id' => ['required', 'integer', 'exists:products,id'],
            'source_product_ids' => ['required', 'array', 'min:1'],
            'source_product_ids.*' => ['integer', 'exists:products,id'],
            'group_name' => ['required', 'string', 'max:500'],
            'variant_options' => ['sometimes', 'array'],
            'variant_options.*' => ['array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $data = $validator->validated();
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $targetId = (int) ($data['target_product_id'] ?? 0);
            $sourceIds = array_map('intval', $data['source_product_ids'] ?? []);

            if (in_array($targetId, $sourceIds, true)) {
                $validator->errors()->add(
                    'source_product_ids',
                    'target_product_id no puede estar en source_product_ids.'
                );
            }

            if (count($sourceIds) !== count(array_unique($sourceIds))) {
                $validator->errors()->add(
                    'source_product_ids',
                    'source_product_ids no puede contener duplicados.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'target_product_id.exists' => 'El producto target no existe.',
            'source_product_ids.*.exists' => 'Uno de los productos source no existe.',
            'group_name.required' => 'El nombre del grupo es obligatorio.',
        ];
    }
}
