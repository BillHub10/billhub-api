<?php

namespace App\Http\Requests\API\V1\BankAccount;

use App\Models\BankAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetRequest extends FormRequest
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
                    $exists = BankAccount::where('id', $value)->orWhere('account_number', $value)->count() === 1;
                    if (! $exists) {
                        $fail(__('validation.exists', ['attribute' => $attribute]));
                    }
                },
            ],
            'hold_id' => 'nullable|exists:bank_account_holds,id'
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
