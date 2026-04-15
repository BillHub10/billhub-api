<?php

namespace App\Http\Requests\API\V1\InternalBillRequest;

use App\Models\InternalBill;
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
            'type' => ['required', 'string', Rule::in(['single', 'package'])],
            'receiver_company_id' => ['required_if:type,single', 'uuid'],
            'bank_account_id'     => ['required_if:type,single', 'uuid', 'exists:bank_accounts,id'],
            'requested_amount'    => ['required', 'numeric', 'min:0'],
            'provider_id'         => ['required_if:type,package', 'uuid', 'exists:cash_providers,id'],
            'provider_clabe'      => ['required_if:type,package', 'digits:18'],
            'hours'               => ['required_if:type,package', 'integer', 'min:0'],
            'items'               => ['required_if:type,package', 'array', 'min:1'],
            'items.*.company_id'  => ['required_if:type,package', 'uuid', 'exists:companies,id'],
            'items.*.amount'      => ['required_if:type,package', 'numeric', 'min:0.01'],
        ];
    }
}
