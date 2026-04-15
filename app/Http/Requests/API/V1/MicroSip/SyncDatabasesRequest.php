<?php

namespace App\Http\Requests\API\V1\MicroSip;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncDatabasesRequest extends FormRequest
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
            '*.name'             => 'required|string',
            '*.full_path'        => 'required|string',
            '*.size_bytes'       => 'nullable|integer',
            '*.last_modified_at' => 'nullable|date',
        ];
    }
}
