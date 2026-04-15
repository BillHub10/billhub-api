<?php

namespace App\Http\Requests\API\V1\Template;

use App\Models\Fee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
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
            'id' => 'required|exists:templates,id',
            'account_id' => 'exists:accounts,id',
            'name' => 'required|max:255',
            'fees' => 'required|array',
            'fees.*.value' => 'required|numeric',
            'fees.*.type' => [
                'required',
                Rule::in(Fee::$types),
            ],
            'fees.*.description' => 'max:255',
            'fees.*.commissioner_account_id' => 'nullable|max:255|exists:accounts,id',
        ];
    }

    /**
     * Add parameters to be validated.
     *
     * @param  null  $keys
     */
    public function all($keys = null): array
    {
        return array_replace_recursive(
            parent::all(),
            $this->route()->parameters()
        );
    }
}
