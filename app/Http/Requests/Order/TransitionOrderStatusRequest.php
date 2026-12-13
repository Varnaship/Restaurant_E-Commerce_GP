<?php

namespace App\Http\Requests\Order;

use App\Models\Purchase;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionOrderStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize transition note before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'note' => InputSanitizer::cleanText($this->input('note')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Purchase::STATUSES)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
