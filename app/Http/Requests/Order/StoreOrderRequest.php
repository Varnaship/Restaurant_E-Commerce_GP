<?php

namespace App\Http\Requests\Order;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize contact and note inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount_code' => InputSanitizer::cleanText($this->input('discount_code')),
            'contact_email' => InputSanitizer::cleanText($this->input('contact_email')),
            'contact_phone' => InputSanitizer::cleanText($this->input('contact_phone')),
            'shipping_address' => InputSanitizer::cleanText($this->input('shipping_address')),
            'currency' => strtoupper((string) InputSanitizer::cleanText($this->input('currency', 'BGN'))),
            'notes' => InputSanitizer::cleanText($this->input('notes')),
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
            'is_delivery' => ['sometimes', 'boolean'],
            'delivery_address_id' => ['nullable', 'integer', 'exists:adress,AddressID'],
            'contact_email' => ['required', 'string', 'email:rfc', 'max:120'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'shipping_address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'in:BGN,EUR,USD'],
            'discount_code' => ['nullable', 'string', 'max:28'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
