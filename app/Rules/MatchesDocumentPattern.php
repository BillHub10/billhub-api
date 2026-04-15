<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Support\Validation\DocumentTypePatterns;
use Exception;
use MetoLabs\TextExtractor\TextExtractor;

class MatchesDocumentPattern implements ValidationRule
{
    /**
     * Type.
     *
     * @var string
     */
    protected string $type;

    /**
     * Constructor.
     *
     * @param string $type
     */
    public function __construct(string $type)
    {
        $this->type = $type;
    }

    /**
     * Run the validation rule.
     *
     * @param string $attribute
     * @param mixed $value
     * @param Closure $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $patterns = DocumentTypePatterns::patterns($this->type);

        if (is_null($patterns)) {
            return;
        }

        try {
            $pages = $this->type === 'power_of_attorney' ? [1] : [1, 2];
            $text = TextExtractor::from($value->getPathname(), $value->extension(), $pages);
        } catch (Exception $e) {
            $fail('Failed to extract text from the document.');
            return;
        }

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return;
            }
        }

        $fail(__('validation.custom.document.type', ['type' => __("custom.documents.$this->type")]));
    }
}
