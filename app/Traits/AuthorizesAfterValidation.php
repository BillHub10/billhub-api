<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;

/**
 *  This trait to run the authorize after a valid validation
 */
trait AuthorizesAfterValidation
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
     *  Set the logic after the validation
     *
     * @param $validator
     * @return void
     * @throws AuthorizationException
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $validator->failed() && ! $this->authorizeValidated()) {
                $this->failedAuthorization();
            }
        });
    }

    /**
     *  Define the abstract method to run the logic.
     *
     * @return bool
     */
    abstract public function authorizeValidated(): bool;
}
