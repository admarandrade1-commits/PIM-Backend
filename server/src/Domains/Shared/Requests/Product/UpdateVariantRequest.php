<?php

declare(strict_types=1);

namespace Domains\Shared\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'options' => ['required', 'array'],
        ];
    }
}
