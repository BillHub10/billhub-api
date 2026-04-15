<?php

namespace App\Rules;

use App\Models\Invitation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class InvitationRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param string $attribute
     * @param mixed $value
     * @param Closure $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $invitation = Invitation::where('email', request()->input('email'))->where('token', $value);
        if (! $invitation->exists()) {
            $fail('Invalid email or invitation token.');
        }
    }
}
