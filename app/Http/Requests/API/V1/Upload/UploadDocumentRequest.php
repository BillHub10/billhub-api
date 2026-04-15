<?php

namespace App\Http\Requests\API\V1\Upload;

use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Rules\MatchesDocumentPattern;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDocumentRequest extends FormRequest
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
            'token' => 'required|string|exists:document_requests,token',
            'type' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::in(Document::$types),
            ],
            'file' => [
                'bail',
                'required_with:type',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                new MatchesDocumentPattern($this->input('type')),
            ],
        ];
    }

    /**
     * Add custom validation rules.
     *
     * @param $validator
     * @return void
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $documentRequest = DocumentRequest::where('token', $this->route('token'))->first();

            if ($documentRequest->status !== 'active') {
                $validator->errors()->add('type', __('validation.custom.document.request.closed'));
                return;
            }

            if (! $documentRequest) {
                $validator->errors()->add('token', __('validation.custom.token.invalid'));
                return;
            }

            if ($documentRequest->expires_at < now()) {
                $validator->errors()->add('token', __('validation.custom.token.expired'));
            }

            $requiredTypes = $documentRequest->requires ?? [];
            $type = $this->input('type');

            if (! in_array($type, $requiredTypes)) {
                $validator->errors()->add('type', __('validation.custom.document.type.not_required'));
            }
        });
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
