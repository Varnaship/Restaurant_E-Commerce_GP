<?php

namespace App\Http\Requests\Admin;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class UpsertProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize text inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => InputSanitizer::cleanText($this->input('name')),
            'description' => InputSanitizer::cleanText($this->input('description', '')),
            'currency' => strtoupper((string) InputSanitizer::cleanText($this->input('currency', 'BGN'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:category,CategoryID'],
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'weight' => ['nullable', 'integer', 'min:0'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'in:BGN,EUR,USD'],
            'is_active' => ['sometimes', 'boolean'],
            'promo_code_id' => ['nullable', 'integer', 'exists:promocodes,PromoCodeID'],
        ];
    }
}
