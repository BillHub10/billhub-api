<?php

namespace App\Http\Requests\API\V1\BankTransaction;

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
            'transactions' => 'required|array',
            'transactions.*.bank_id' => 'required|string|size:3|exists:banks,id',
            'transactions.*.date' => 'required|date',
            'transactions.*.time' => 'nullable|date_format:H:i:s',
            'transactions.*.type' => 'required|string|in:credit,debit',
            'transactions.*.amount' => 'required|numeric|min:0',
            'transactions.*.balance' => 'required|numeric',
            'transactions.*.description' => 'required|string|max:500',
            'transactions.*.reference' => 'nullable|string|max:100',
            'transactions.*.account_number' => 'required|string|max:20',
            'transactions.*.beneficiary_name' => 'nullable|string|max:255',
            'transactions.*.beneficiary_account' => 'nullable|string|max:20',
            'transactions.*.tracking_key' => 'nullable|string|max:100',
            'transactions.*.raw_data' => 'nullable|array',
        ];
    }
}
