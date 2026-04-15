<?php

namespace App\Http\Requests\API\V1\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBuyerRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'buyer_id' => ['required', 'uuid'],
            'commission_type' => ['required', 'string'],
            'commission_value' => ['required', 'numeric', 'min:0'],
            'commission_base' => ['nullable', 'string', 'in:total,subtotal'],
        ];
    }
}
