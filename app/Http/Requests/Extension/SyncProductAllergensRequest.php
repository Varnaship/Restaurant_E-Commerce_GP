<?php

namespace App\Http\Requests\Extension;

use Illuminate\Foundation\Http\FormRequest;

class SyncProductAllergensRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'allergen_ids' => ['required', 'array'],
            'allergen_ids.*' => ['integer', 'exists:allergens,AllergenID'],
        ];
    }
}
