<?php

namespace App\Http\Requests\API\V1\SAT;

use Illuminate\Foundation\Http\FormRequest;

class DeleteArticle69BRequest extends FormRequest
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
     * Get the validation rules.
     *
     * @return array[]
     */
    public function rules(): array
    {
        return [
            'rfc' => 'required|exists:sat_article_69b_list,rfc',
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
