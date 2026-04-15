<?php

namespace App\Http\Requests\API\V1\OCR;

use App\Models\Document;
use App\Rules\MatchesDocumentPattern;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OCRRequest extends FormRequest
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
                Rule::in(Document::$types),
            ],
            'file' => [
                'required_with:type',
                'file',
                'mimes:pdf',
                'max:16384',
                new MatchesDocumentPattern($this->route('type')),
            ],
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
