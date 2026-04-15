<?php

namespace App\Http\Requests\API\V1\Company;

use App\Models\Company;
use App\Models\SAT\Regime;
use App\Models\User;
use Closure;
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
            'rfc' => 'required|max:13', //unique:companies,rfc
            'alias' => 'nullable|max:255',
            'name' => 'required|max:255',
            'trade_name' => 'nullable|max:255',
            'usage' => [
                'nullable',
                'string',
                'max:255',
                Rule::in(Company::$usages),
            ],
            'status' => [
                'nullable',
                'string',
                'max:255',
                Rule::in(Company::$statuses),
            ],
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
            'regimes' => [
                'required',
                'array',
                'min:1',
            ],
            'regimes.*' => [
                'required',
                'exists:sat_regimes,id',
            ],
            'promoter_id' => [
                Rule::requiredIf(function () {
                    return $this->user()?->hasRole('leader') ?? false;
                }),
                'nullable',
                'string',
                'uuid',
                function (string $attribute, mixed $value, Closure $fail) {
                    $user = User::find($value);

                    if (! $user?->hasRole('promoter')) {
                        $fail("The selected {$attribute} must be a promoter.");
                    }
                },
            ],
            'contact_emails' => 'nullable|array|distinct',
            'contact_emails.*.email' => 'nullable|email|max:255',
            'contact_emails.*.tag' => 'nullable|string|max:255',
            'start_date' => 'nullable|max:255|date_format:Y-m-d',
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
            'client_id' => 'nullable|size:36|uuid|exists:clients,id',
            'industry_id' => 'nullable|size:36|uuid|exists:industries,id',
        ];
    }
}
