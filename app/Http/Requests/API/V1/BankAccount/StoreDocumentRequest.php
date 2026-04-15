<?php

namespace App\Http\Requests\API\V1\BankAccount;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Authorize request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'uuid',
                'exists:bank_accounts,id',
            ],

            'type' => [
                'required',
                'string',
                Rule::in(Document::$types),
            ],

            'file' => [
                'required',
                'file',
                'max:10240', // 10MB
                'mimes:pdf,jpg,jpeg,png,webp',
            ],
        ];
    }

    /**
     * Custom attributes (nice API errors).
     */
    public function attributes(): array
    {
        return [
            'id' => 'bank account',
            'type' => 'document type',
            'file' => 'document file',
        ];
    }
}
