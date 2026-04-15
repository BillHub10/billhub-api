<?php

namespace App\Http\Requests\API\V1\BankAccount;

use App\Models\BankAccount;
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
            'id' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $exists = BankAccount::query()
                        ->where('id', $value)
                        ->orWhere('account_number', $value)
                        ->exists();

                    if (! $exists) {
                        $fail(__('validation.exists', ['attribute' => $attribute]));
                    }
                },
            ],

            // Relations
            'client_id' => ['sometimes', 'exists:clients,id'],
            'bank_id' => ['sometimes', 'nullable', 'exists:banks,id'],

            // Account identifiers
            'branch' => ['nullable', 'string', 'max:255'],
            'account_number' => [
                'nullable',
                'string',
                'regex:/^\d{1,12}$/',
            ],
            'clabe' => ['sometimes', 'nullable', 'string', 'size:18'],

            'credit_card_number' => [
                'nullable',
                'string',
                'regex:/^\d{13,19}$/',
            ],

            'credit_card_exp_month' => [
                'nullable',
                'integer',
                'between:1,12',
            ],

            'credit_card_exp_year' => [
                'nullable',
                'integer',
                'min:' . now()->year,
                'max:' . (now()->year + 20),
            ],

            'debit_card_number' => [
                'nullable',
                'string',
                'regex:/^\d{13,19}$/',
            ],

            'debit_card_exp_month' => [
                'nullable',
                'integer',
                'between:1,12',
            ],

            'debit_card_exp_year' => [
                'nullable',
                'integer',
                'min:' . now()->year,
                'max:' . (now()->year + 20),
            ],

            // Core fields
            'currency' => ['sometimes', 'in:mxn,usd'],
            'usage' => ['sometimes', Rule::in(BankAccount::$usages)],

            // Statuses (relation)
            'statuses' => ['sometimes', 'array'],
            'statuses.*' => ['string', Rule::in(BankAccount::$statuses)],

            // Banking package
            'bank_package' => ['nullable', 'string', 'max:255'],

            // FX agreement
            'has_fx_agreement' => ['required', 'boolean'],

            // FX advisor
            'fx_advisor_name' => ['nullable', 'string', 'max:255'],
            'fx_advisor_email' => ['nullable', 'email', 'max:255'],
            'fx_advisor_phone' => ['nullable', 'string', 'max:30'],

            // Branch executive
            'branch_executive_name' => ['nullable', 'string', 'max:255'],
            'branch_executive_phone' => ['nullable', 'string', 'max:30'],

            // Flags
            'is_active' => ['sometimes', 'boolean'],
            'is_internal' => ['sometimes', 'boolean'],
            'is_commission_only' => ['sometimes', 'boolean'],
            'is_return' => ['sometimes', 'required_without:is_investment', 'boolean'],
            'is_investment' => ['sometimes', 'required_without:is_return', 'boolean'],

            // Status fields
            'status' => ['sometimes', 'nullable', 'string', 'max:50'],
            'legal_status' => ['sometimes', 'nullable', 'string', 'max:50'],
            'out_of_list_at' => ['sometimes', 'nullable', 'date'],
            'canceled_at' => ['sometimes', 'nullable', 'date'],

            // Bank products
            'has_checkbook' => ['sometimes', 'boolean'],

            // Business info
            'business_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'business_line' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rfc' => ['sometimes', 'nullable', 'string', 'max:20'],

            // Contacts
            'representative_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'secondary_representative_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'signing_user_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'branch_name' => ['sometimes', 'nullable', 'string', 'max:255'],

            // Token / credentials
            'mail_password' => ['sometimes', 'nullable', 'string', 'max:1024'],
            'token_expiration_date' => ['sometimes', 'nullable', 'date'],
            'token_days' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'token_serial_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'token_status' => ['sometimes', 'nullable', 'string', 'max:50'],

            // Accounting / contract
            'accounting_notes' => ['sometimes', 'nullable', 'string'],
            'contract_type' => ['sometimes', 'nullable', 'string', 'max:100'],

            // Fees
            'monthly_commission' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'spei_commission' => ['sometimes', 'nullable', 'numeric', 'min:0'],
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
