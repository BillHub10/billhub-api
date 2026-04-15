<?php

namespace App\Http\Requests\API\V1\BankAccount;

use App\Models\BankAccount;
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
            // Relations
            'client_id' => ['required', 'exists:clients,id'],
            'bank_id' => [
                'nullable',
                'exists:banks,id',
            ],

            // Account identifiers
            'branch' => ['nullable', 'string', 'max:255'],
            'account_number' => [
                'nullable',
                'string',
                'regex:/^\d{1,12}$/',
            ],
            'clabe' => ['nullable', 'string', 'size:18'],

            'credit_card_number' => [
                'nullable',
                'string',
                'regex:/^\d{13,19}$/',
                'required_with:credit_card_exp_month,credit_card_exp_year',
            ],

            'credit_card_exp_month' => [
                'nullable',
                'integer',
                'between:1,12',
                'required_with:credit_card_number',
            ],

            'credit_card_exp_year' => [
                'nullable',
                'integer',
                'min:' . now()->year,
                'required_with:credit_card_number',
            ],

            'debit_card_number' => [
                'nullable',
                'string',
                'regex:/^\d{13,19}$/',
                'required_with:debit_card_exp_month,debit_card_exp_year',
            ],

            'debit_card_exp_month' => [
                'nullable',
                'integer',
                'between:1,12',
                'required_with:debit_card_number',
            ],

            'debit_card_exp_year' => [
                'nullable',
                'integer',
                'min:' . now()->year,
                'required_with:debit_card_number',
            ],

            // Core fields
            'currency' => ['required', 'in:mxn,usd'],
            'usage' => ['required', Rule::in(BankAccount::$usages)],

            // Statuses (relation)
            'statuses' => [
                'required',
                'array',
            ],
            'statuses.*' => [
                'string',
                Rule::in(BankAccount::$statuses),
            ],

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
            'is_active' => ['required', 'boolean'],
            'is_internal' => ['required', 'boolean'],
            'is_commission_only' => ['required', 'boolean'],
            'is_return' => ['required_without:is_investment', 'boolean'],
            'is_investment' => ['required_without:is_return', 'boolean'],

            // Status fields
            'status' => ['nullable', 'string', 'max:50'],
            'legal_status' => ['nullable', 'string', 'max:50'],
            'out_of_list_at' => ['nullable', 'date'],
            'canceled_at' => ['nullable', 'date'],

            // Bank products
            'has_checkbook' => ['nullable', 'boolean'],

            // Business info
            'business_name' => ['nullable', 'string', 'max:255'],
            'business_line' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'max:20'],

            // Contacts
            'representative_name' => ['nullable', 'string', 'max:255'],
            'secondary_representative_name' => ['nullable', 'string', 'max:255'],
            'signing_user_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'branch_name' => ['nullable', 'string', 'max:255'],

            // Token / credentials
            'mail_password' => ['nullable', 'string', 'max:1024'],
            'token_expiration_date' => ['nullable', 'date'],
            'token_days' => ['nullable', 'integer', 'min:0'],
            'token_serial_number' => ['nullable', 'string', 'max:100'],
            'token_status' => ['nullable', 'string', 'max:50'],

            // Accounting / contract
            'accounting_notes' => ['nullable', 'string'],
            'contract_type' => ['nullable', 'string', 'max:100'],

            // Fees
            'monthly_commission' => ['nullable', 'numeric', 'min:0'],
            'spei_commission' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
