<?php

namespace App\Http\Requests\Extension;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize courier name and phone before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'first_name' => InputSanitizer::cleanText($this->input('first_name')),
            'second_name' => InputSanitizer::cleanText($this->input('second_name')),
            'last_name' => InputSanitizer::cleanText($this->input('last_name')),
            'phone' => InputSanitizer::cleanText($this->input('phone')),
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
            'first_name' => ['required', 'string', 'min:2', 'max:32'],
            'second_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'min:2', 'max:32'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
