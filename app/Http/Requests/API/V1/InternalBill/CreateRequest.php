<?php

namespace App\Http\Requests\API\V1\InternalBill;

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
            'type' => [
                'required',
                'string',
                Rule::in(InternalBill::$types),
            ],
            'receiver_company_id' => 'required|exists:companies,id',
            'amount' => 'required|numeric|min:0.01',
        ];
    }
}
