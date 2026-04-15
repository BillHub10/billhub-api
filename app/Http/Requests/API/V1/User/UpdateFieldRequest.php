<?php

namespace App\Http\Requests\API\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFieldRequest extends FormRequest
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
            'id' => 'required|string|size:36|uuid|exists:users,id',
            'field' => [
                'required',
                Rule::in([
                    'internal_id',
                    'name',
                    'lastname',
                    'password',
                    'email',
                    'mobile',
                    'is_active',
                    'has_delivery_enabled',
                    'image',
                    'help_desk_id',
                    'role',
                    'commission_type',
                    'commission_value',
                    'commission_base',
                ]),
            ],
        ];
    }

    /**
     * Add route parameters to be included in validation.
     *
     * @param null $keys
     * @return array
     */
    public function all($keys = null): array
    {
        return array_replace_recursive(
            parent::all($keys),
            $this->route()->parameters()
        );
    }
}
