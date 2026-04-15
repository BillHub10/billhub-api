<?php

namespace App\Http\Requests\API\V1\Bill;

use App\Models\Bill;
use App\Models\BillReturn;
use App\Rules\UniqueFileHash;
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
            'account_id' => 'nullable|exists:accounts,id',
            'client_id' => 'required|exists:clients,id',
            'template_id' => 'nullable|exists:templates,id',
            'cfdi_usage' => [
                'required',
                'string',
                'max:255',
                Rule::in(Bill::$usages),
            ],
            'type' => [
                'required',
                'string',
                'max:255',
                Rule::in(Bill::$types),
            ],
            'regime_id' => [
                'required',
                'exists:sat_regimes,id',
            ],
            'industry_id' => 'required|exists:industries,id',
            'company_id' => 'required|exists:companies,id',
            'help_desk_id' => 'required|exists:help_desks,id',
            'causer_id' => 'required|exists:users,id',
            'tracking_id' => 'nullable|string|max:30',
            'is_draft' => 'required|boolean',
            'notes' => 'nullable|string',
            'concepts' => 'required|array',
            'concepts.*.concept_id' => 'required|exists:concepts,id',
            'concepts.*.qty' => 'required|integer|min:1',
            'concepts.*.description' => 'nullable|string|max:255',
            'concepts.*.discount' => 'nullable|numeric|min:0',
            'concepts.*.amount' => 'required|numeric|min:0',
            'concepts.*.subtotal' => 'required|numeric|min:0',
            'concepts.*.tax' => 'required|numeric|min:0',
            'concepts.*.total' => 'required|numeric|min:0',
            'payments' => [
                'nullable',
                'array',
                'min:1',
            ],
            'payments.*.file' => [
                'nullable',
                'file',
                'mimes:pdf,jpeg,jpg,png',
                new UniqueFileHash('bill_payments', 'hash', 'sha256'),
            ],
            'payments.*.amount' => [
                'nullable',
                'numeric',
            ],
            'payments.*.tracking_id' => [
                'nullable',
                'string',
                'max:30',
            ],
            'payments.*.type' => [
                'nullable',
                'string',
                'in:pue,ppd',
            ],
            'returns' => [
                'required_if:type,full',
                'nullable',
                'array',
            ],
            'returns.*.amount' => [
                'required_unless:returns.*.type,bulk_payment',
                'numeric',
                'min:0',
            ],
            'returns.*.type' => [
                'required',
                Rule::in(BillReturn::$types),
            ],
            'returns.*.currency' => [
                'required',
                Rule::in(BillReturn::$currencies),
            ],
            'returns.*.bank_id' => [
                'required_with:returns.*.transfer_type',
                'required_if:returns.*.transfer_type,clabe',
                'nullable',
                'string',
                'max:255',
                'exists:banks,id',
            ],
            'returns.*.bank_name' => [
                'required_if:returns.*.type,transfer,card_payment',
                'nullable',
                'string',
                'max:255',
                'exists:banks,name',
            ],
            'returns.*.to_external_account_name' => [
                'required_if:returns.*.type,transfer,card_payment',
                'nullable',
                'string',
                'max:255',
            ],
            'returns.*.to_external_account_id' => [
                'required_if:returns.*.type,transfer,card_payment',
                'nullable',
                'string',
            ],
            'returns.*.transfer_type' => [
                'required_if:returns.*.type,clabe,card_payment',
                'nullable',
                Rule::in(BillReturn::$transferTypes),
            ],
            'returns.*.description' => [
                'required_if:returns.*.type,transfer,card_payment',
                'nullable',
                'string',
                'max:30',
            ],
            'returns.*.reference' => [
                'nullable',
                'string',
                'max:16',
            ],
            'returns.*.tracking_id' => [
                'nullable',
                'string',
                'max:30',
            ],
            'returns.*.recipient' => [
                'required_if:returns.*.type,withdrawal',
                'nullable',
                'string',
                'max:255',
            ],
            'returns.*.delivery_type' => [
                'required_if:returns.*.type,withdrawal',
                'nullable',
                Rule::in(BillReturn::$deliveryTypes),
            ],
            'returns.*.delivery_address' => [
                'required_if:returns.*.delivery_type,deliver',
                'nullable',
                'string',
                'max:255',
            ],
            'returns.*.delivery_schedule' => [
                'required_if:returns.*.type,withdrawal',
                'nullable',
                'string',
                'size:11'
            ],
            'returns.*.denomination' => [
                'required_if:returns.*.type,withdrawal',
                'nullable',
                'numeric',
                Rule::in([500, 200, 100, 50, 20])
            ],
            'returns.*.massive' => [
                'required_if:returns.*.type,bulk_payment',
                'nullable',
                'array',
            ],

            'returns.*.massive.*.type' => [
                'required_if:returns.*.type,bulk_payment',
                Rule::in(BillReturn::$types),
            ],

            'returns.*.massive.*.amount' => [
                'required_if:returns.*.type,bulk_payment',
                'numeric',
                'min:0',
            ],

            'returns.*.massive.*.currency' => [
                'required_if:returns.*.type,bulk_payment',
                Rule::in(BillReturn::$currencies),
            ],

            'returns.*.massive.*.bank_name' => [
                'nullable',
                'string',
                'max:255',
                'exists:banks,name',
            ],

            'returns.*.massive.*.to_external_account_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'returns.*.massive.*.to_external_account_id' => [
                'nullable',
                'string',
            ],

            'returns.*.massive.*.transfer_type' => [
                'nullable',
                Rule::in(BillReturn::$transferTypes),
            ],
            'payment_type' => [
                'required',
                'string',
                Rule::in(Bill::$paymentTypes),
            ],
            'payment_method' => [
                'required',
                'numeric',
                Rule::in(Bill::$paymentMethods),
            ],
            'seller_id' => [
                'required',
                'string',
                'size:36',
                'uuid',
                'exists:users,id',
            ],
            'commission_type' => [
                'required',
                'string',
                'in:percentage',
            ],
            'commission_value' => [
                'required',
                'numeric',
            ],
            'commission_base' => [
                'required',
                'string',
                'in:total,subtotal',
            ],
            'related_bill_id' => [
                'nullable',
                'string',
                'size:36',
                'uuid',
                'exists:bills,id',
            ]
        ];
    }
}
