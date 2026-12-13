<?php

namespace App\Http\Requests\Extension;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize street address before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'address_name' => InputSanitizer::cleanText($this->input('address_name')),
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
            'city_id' => ['required', 'integer', 'exists:city,CityID'],
            'address_name' => ['required', 'string', 'min:3', 'max:64'],
        ];
    }
}
