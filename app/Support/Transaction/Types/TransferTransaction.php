<?php

namespace App\Support\Transaction\Types;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LVR\CreditCard\CardNumber;

class TransferTransaction extends TransactionType
{
    /**
     * Process the transfer transaction.
     *
     * @return Transaction
     */
    public function handle(): Transaction
    {
        $transferType = $this->get('transfer_type');

        return Transaction::create([
            'amount' => $this->get('amount'),
            'base_amount' => $this->get('amount'),
            'description' => $this->get('description'),
            'from_account_id' => $this->get('from_account_id'),
            'to_account_id' => $transferType === 'internal' ? $this->get('to_account_id') : null,
            'to_external_account_id' => $transferType !== 'internal' ? $this->get('to_external_account_id') : null,
            'bank_id' => $this->get('bank_id'),
            'meta' => array_merge($this->context->extra, $this->get('meta') ?? []),
            ...$this->fixedValues(),
        ]);
    }

    /**
     * Set default fixed values.
     *
     * @return array
     */
    protected function fixedValues(): array
    {
        $transferType = $this->get('transfer_type');

        return [
            'type' => 'transfer',
            'transfer_type' => $transferType,
            'status' => $transferType === 'internal' ? 'completed' : 'pending',
            'tracking_id' => $this->context->trackingId,
        ];
    }

    /**
     * Get validation rules (public static).
     *
     * @return string[]
     */
    public static function rules(): array
    {
        return [
            'transfer_type' => [
                'required',
                'string',
                Rule::in(Transaction::$transferTypes),
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
            'from_account_id' => [
                'required',
                'string',
                'uuid',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $account = Account::find($value);
                    if ($account) {
                        $total = $this->get('amount');

                        if ($account->balance < $total) {
                            $fail(__('validation.balance', ['attribute' => __("validation.attributes.$attribute")]));
                        }
                    }
                },
            ],
            'to_account_id' => 'required|exists:accounts,id',
            'to_external_account_id' => [
                Rule::requiredIf(function () {
                    return in_array($this->get('transfer_type'), ['amex', 'clabe', 'debit_card']);
                }),
                'nullable',
                'string',
                'regex:/^(\d{15,16}|\d{18})$/',
                function ($attribute, $value, $fail) {
                    $length = strlen($value);
                    if ($length === 16 || $length === 17) {
                        $ccValidator = Validator::make([$attribute => $value], [
                            $attribute => new CardNumber(),
                        ]);

                        if (! $ccValidator->passes()) {
                            $fail(__('validation.credit_card'), ['attribute' => __("validation.attributes.$attribute")]);
                        }
                    }
                },
            ],
            'to_external_account_name' => [
                Rule::requiredIf(function () {
                    return in_array($this->get('transfer_type'), ['amex', 'clabe', 'debit_card']);
                }),
                'nullable',
                'string',
            ],
            'bank_id' => [
                Rule::requiredIf(function () {
                    return $this->get('transfer_type') == 'clabe';
                }),
                'nullable',
                'numeric',
                'digits:3',
                'exists:banks,id',
            ],
            'meta' => 'nullable|array',
        ];
    }
}
