<?php

namespace App\Http\Requests\API\V1\Account;

use App\Models\Account;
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
            'client_id' => 'exists:clients,id',
            'name' => 'nullable|max:255',
            'description' => 'nullable|max:255',
            'type' => [
                'required',
                Rule::in(Account::$types),
            ],
            'is_active' => 'required|boolean',
        ];
    }
}
