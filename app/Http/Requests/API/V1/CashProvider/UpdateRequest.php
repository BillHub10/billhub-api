<?php

namespace App\Http\Requests\API\V1\CashProvider;

use App\Models\CashProvider;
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
            'id' => 'required|exists:cash_providers,id',
            'name' => 'nullable|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:255',
            'address' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
            'companies' => 'array|nullable',
            'companies.*' => 'uuid|exists:companies,id|distinct',
            'delivery_times' => 'array|nullable',
            'delivery_times.*' => [
                'string',
                Rule::in(['12h', '24h', '48h', 'safeguarded']),
            ],
            'bank_accounts' => 'array|nullable',
            'bank_accounts.*.clabe' => 'required|string|size:18',
            'bank_accounts.*.bank_id' => 'required|string|max:10',
            'bank_accounts.*.account_number' => 'required|string|max:50',
        ];
    }

    /**
     * Add parameters to be validated.
     *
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
