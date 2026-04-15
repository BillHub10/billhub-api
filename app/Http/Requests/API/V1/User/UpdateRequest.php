<?php

namespace App\Http\Requests\API\V1\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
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
            'id' => 'required|string|size:36|uuid|exists:users,id',
            'name' => 'required|string|max:255',
            'lastname' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:13',
            'role' => 'nullable|string|exists:roles,name',
            'is_active' => 'required|boolean',
            'help_desk_id' => 'nullable|string|size:36|uuid|exists:help_desks,id',
            'has_delivery_enabled' => [
                'boolean',
                function ($attribute, $value, $fail) {
                    $userId = $this->input('id');
                    $user = User::find($userId);

                    $role = $this->input('role') ?? $user?->role?->name;

                    if ($role === 'promoter' && is_null($value)) {
                        $fail("The {$attribute} field is required when role is promoter.");
                    }
                },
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
