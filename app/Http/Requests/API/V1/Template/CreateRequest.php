<?php

namespace App\Http\Requests\API\V1\Template;

use App\Models\Account;
use App\Models\Fee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends FormRequest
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
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|exists:accounts,id',
            'name' => 'required|max:255',
            'fees' => [
                'required',
                'array',
            ],
            'fees.*.value' => 'required|numeric|min:0|max:100',
            'fees.*.type' => [
                'required',
                'string',
                Rule::in(Fee::$types),
            ],
            'fees.*.commissioner_account_id' => 'required|string|uuid|exists:accounts,id',
        ];
    }
}
