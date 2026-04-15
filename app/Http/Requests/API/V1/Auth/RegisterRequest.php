<?php

namespace App\Http\Requests\API\V1\Auth;

use App\Rules\InvitationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'lastname' => 'nullable|string|max:255',
            'email' => 'required|string|max:255|email|unique:users,email',
            'mobile' => 'required|string|max:13',
            'country' => [
                'required',
                'string',
                'max:2',
                'exists:countries,code',
            ],
            'password_confirmation' => 'required|string|max:255',
            'password' => 'required|string|max:255|confirmed',
            'invitation_token' => [
                'required',
                'string',
                'max:255',
                new InvitationRule(),
            ],
        ];
    }
}
