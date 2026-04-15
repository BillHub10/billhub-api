<?php

namespace App\Http\Requests\API\V1\User;

use App\Rules\InvitationRule;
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
        $rules = [
            'name' => 'required|string|max:255',
            'lastname' => 'nullable|string|max:255',
            'email' => 'required|string|max:255|email|unique:users,email',
            'mobile' => 'nullable|string|max:13',
            'role' => 'required|string|exists:roles,name',
            'timezone' => 'required|string',
            'is_active' => 'required|boolean',
            'has_delivery_enabled' => 'required_if:role,promoter|boolean',
            'help_desk_id' => 'nullable|string|size:36|uuid|exists:help_desks,id',
        ];

        if ($this->user()?->hasRole('promoter') && $this->input('role') === 'associate') {
            $rules['commission_type']  = ['required', Rule::in(['percentage', 'fixed'])];
            $rules['commission_value'] = ['required', 'numeric', 'min:0'];
            $rules['commission_base']  = ['required', Rule::in(['total', 'subtotal'])];
        }

        return $rules;
    }
}
