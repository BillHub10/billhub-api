<?php

namespace App\Http\Requests\API\V1\Client;

use App\Models\Client;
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
        return [
            'type' => [
                'required',
                'string',
                'max:255',
                Rule::in(Client::$types),
            ],
            'name' => 'required|string|max:255',
            'lastname' => [
                'required_if:type,individual',
                'string',
                'max:255',
            ],
            'alias' => 'required|string|max:255',
            'email' => 'required|string|max:255|email|unique:clients,email',
            'mobile' => 'nullable|string|max:13|unique:clients,mobile',
            'address' => 'nullable|string|max:255',
            'address_2' => 'nullable|string|max:255',
            'industry_id' => 'nullable|string|size:36|uuid|exists:industries,id',
            'country_id' => 'nullable|integer|exists:countries,id',
            'state_id' => 'nullable|integer|exists:states,id',
            'city_id' => 'nullable|integer|exists:cities,id',
        ];
    }
}
