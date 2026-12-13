<?php

namespace App\Http\Requests\Admin;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize category name before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => InputSanitizer::cleanText($this->input('name')),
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
            'name' => ['required', 'string', 'min:2', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
