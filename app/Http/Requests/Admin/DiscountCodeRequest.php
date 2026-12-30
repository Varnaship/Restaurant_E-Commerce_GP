<?php

namespace App\Http\Requests\Admin;

use App\Models\PromoCode;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountCodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize promo code name before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper((string) InputSanitizer::cleanText($this->input('code'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var PromoCode|null $discountCode */
        $discountCode = $this->route('discount_code');

        $uniqueRule = Rule::unique('promocodes', 'PromoCodeName');
        if ($discountCode !== null) {
            $uniqueRule->ignore($discountCode->PromoCodeID, 'PromoCodeID');
        }

        $rules = [
            'code' => ['required', 'string', 'min:3', 'max:28', $uniqueRule],
            'discount_type' => ['required', 'string', Rule::in([PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED])],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:product,ProductID'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:category,CategoryID'],
        ];

        if ($this->input('discount_type') === PromoCode::TYPE_PERCENT) {
            $rules['discount_value'][] = 'max:100';
        }

        return $rules;
    }
}
