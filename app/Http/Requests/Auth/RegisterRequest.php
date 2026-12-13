<?php

namespace App\Http\Requests\Auth;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'first_name' => InputSanitizer::cleanText($this->input('first_name')),
            'second_name' => InputSanitizer::cleanText($this->input('second_name')),
            'last_name' => InputSanitizer::cleanText($this->input('last_name')),
            'email' => InputSanitizer::cleanText($this->input('email')),
            'phone' => InputSanitizer::cleanText($this->input('phone')),
            'address_name' => InputSanitizer::cleanText($this->input('address_name')),
            'city_name' => InputSanitizer::cleanText($this->input('city_name')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'min:2', 'max:64'],
            'second_name' => ['nullable', 'string', 'max:64'],
            'last_name' => ['required', 'string', 'min:2', 'max:64'],
            'email' => ['required', 'string', 'email:rfc', 'max:120', 'unique:user,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address_name' => ['nullable', 'string', 'max:64'],
            'city_id' => ['nullable', 'integer', 'exists:city,CityID'],
            'city_name' => ['nullable', 'string', 'max:32'],
        ];
    }
}
