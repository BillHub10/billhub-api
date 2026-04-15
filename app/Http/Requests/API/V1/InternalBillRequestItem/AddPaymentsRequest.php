<?php

namespace App\Http\Requests\API\V1\InternalBillRequestItem;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPaymentsRequest extends FormRequest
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
            'id'                     => ['required', 'exists:internal_bill_request_items,id'],
            'payments'               => ['required', 'array', 'min:1'],
            'payments.*.file'        => ['required', 'file'],
            'payments.*.amount'      => ['required', 'numeric', 'min:0.01'],
            'payments.*.bank_id'     => ['required', 'string', 'size:3', 'exists:banks,id'],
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
