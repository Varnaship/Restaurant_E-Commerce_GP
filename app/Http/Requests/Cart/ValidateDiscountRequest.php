<?php

namespace App\Http\Requests\Cart;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class ValidateDiscountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize the discount code string before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount_code' => InputSanitizer::cleanText($this->input('discount_code')),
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
            'discount_code' => ['required', 'string', 'max:28'],
        ];
    }
}
