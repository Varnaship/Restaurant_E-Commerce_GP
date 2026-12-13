<?php

namespace App\Http\Requests\Order;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize cancellation reason before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => InputSanitizer::cleanText($this->input('reason')),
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
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
