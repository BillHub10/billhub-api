<?php

namespace App\Http\Requests\API\V1\Bill;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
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
            'id' => 'required|exists:bills,id',
            'account_id' => 'required|exists:accounts,id',
            'client_id' => 'required|exists:clients,id',
            'template_id' => 'nullable|exists:templates,id',
            'type' => 'required|string|max:50',
            'status' => 'required|string|max:50',
            'industry_id' => 'required|exists:industries,id',
            'company_id' => 'required|exists:companies,id',
            'notes' => 'nullable|string',
            'concepts' => 'required|array',
            'concepts.*.id' => 'required|exists:concepts,id',
            'concepts.*.qty' => 'required|integer|min:1',
            'concepts.*.description' => 'nullable|string|max:255',
            'concepts.*.discount' => 'nullable|numeric|min:0',
            'concepts.*.amount' => 'required|numeric|min:0',
            'concepts.*.subtotal' => 'required|numeric|min:0',
            'concepts.*.tax' => 'required|numeric|min:0',
            'concepts.*.total' => 'required|numeric|min:0',
        ];
    }

    /**
     * Add parameters to be validated
     * @param null $keys
     * @return array
     */
    public function all($keys = null): array
    {
        return array_replace_recursive(
            parent::all(),
            $this->route()->parameters()
        );
    }
}
