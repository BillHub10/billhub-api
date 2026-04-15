<?php

namespace App\Http\Requests\API\V1\Branch;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'contact' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'schedule' => 'nullable|string|max:255',
            'account_id' => 'nullable|uuid|exists:accounts,id',
        ];
    }
}
