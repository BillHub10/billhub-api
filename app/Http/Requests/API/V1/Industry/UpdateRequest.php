<?php

namespace App\Http\Requests\API\V1\Industry;

use App\Models\Industry;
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
            'id' => 'required|string|max:36|uuid|exists:industries,id',
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'credit' => 'required|numeric',
            'type' => [
                'required',
                'string',
                'max:255',
                Rule::in(Industry::$types),
            ],
        ];
    }

    /**
     * Add parameters to be validated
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
