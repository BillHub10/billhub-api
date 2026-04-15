<?php

namespace App\Http\Requests\API\V1\Company;

use App\Models\Company;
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
            'id' => 'required|exists:companies,id',
            'rfc' => 'required|max:13',
            'alias' => 'nullable|max:255',
            'name' => 'required|max:255',
            'trade_name' => 'nullable|max:255',
            'email' => 'required|email|max:255',
            'type' => [
                'required',
                'max:255',
                Rule::in(Company::$types),
            ],
            'entity_type' => [
                'required',
                'max:255',
                Rule::in(Company::$entityTypes),
            ],
            'start_date' => 'nullable|max:255',
            'last_updated_date' => 'nullable|max:255',
            'address_type' => 'nullable|max:255',
            'address_street_name' => 'nullable|max:255',
            'address_ext_num' => 'nullable|max:255',
            'address_int_num' => 'nullable|max:255',
            'address_zipcode' => 'nullable|max:255',
            'address_state' => 'nullable|max:255',
            'address_city' => 'nullable|max:255',
            'address_neighborhood' => 'nullable|max:255',
            'address_cross_street_1' => 'nullable|max:255',
            'address_cross_street_2' => 'nullable|max:255',
            'is_active' => 'required|boolean',
            'is_disposable' => 'nullable|boolean',
            'is_return' => 'nullable|boolean',
            'is_repse' => 'required|boolean',
            'client_id' => 'nullable|size:36|uuid|exists:clients,id',
            'industry_id' => 'nullable|size:36|uuid|exists:industries,id',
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
