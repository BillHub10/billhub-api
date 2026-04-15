<?php

namespace App\Http\Requests\API\V1\Bill;

use App\Models\Bill;
use App\Traits\AuthorizesAfterValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotesRequest extends FormRequest
{
    use AuthorizesAfterValidation;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorizeValidated(): bool
    {
        return Bill::find($this->route('id'))->history()->where('user_id', $this->user()->id)->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'id' => 'required|string|max:36|uuid|exists:bills,id',
            'notes' => 'required|string|max:1024',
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
