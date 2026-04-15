<?php

namespace App\Http\Requests\API\V1\InternalBill;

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
            'issuer_company_id' => 'required|uuid|exists:companies,id',
            'payment' => 'required|array',
            'payment.amount' => 'required|numeric|min:0.01',
            'payment.bank_id' => 'nullable|uuid|exists:banks,id',
            'payment.file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }
}
