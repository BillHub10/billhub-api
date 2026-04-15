<?php

namespace App\Http\Requests\API\V1\Bill;

use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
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
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png',
            'type' => [
                'required',
                'string',
                'max:255',
                Rule::in(Bill::$paymentTypes),
            ],
            'tracking_id' => 'nullable|string|max:16',
            'reference' => 'nullable|string|max:30',
            'amount' => 'required|numeric|min:0',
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
