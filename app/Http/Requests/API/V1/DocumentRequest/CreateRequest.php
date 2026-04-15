<?php

namespace App\Http\Requests\API\V1\DocumentRequest;

use App\Models\Document;
use App\Models\DocumentRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'company_id' => 'required|string|size:36|uuid|exists:companies,id',
            'description' => 'nullable|string|max:1024',
            'requires' => 'required|array|min:1|distinct',
            'requires.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(Document::$types),
            ],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param Validator $validator
     * @return void
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $companyId = $this->input('company_id');

            $hasActiveRequest = DocumentRequest::where('company_id', $companyId)
                ->where('status', 'active')
                ->exists();

            if ($hasActiveRequest) {
                $validator->errors()->add('company_id', __('validation.custom.document.request.active'));
            }
        });
    }
}
