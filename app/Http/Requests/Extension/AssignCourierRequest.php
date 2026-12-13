<?php

namespace App\Http\Requests\Extension;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class AssignCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize optional assignment note.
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
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'courier_id' => ['required', 'integer', 'exists:deliverymen,DeliveryMenID'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
