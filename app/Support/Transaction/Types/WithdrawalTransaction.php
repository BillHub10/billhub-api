<?php

namespace App\Support\Transaction\Types;

use App\Models\Transaction;
use App\Models\Account;
use Illuminate\Validation\Rule;

class WithdrawalTransaction extends TransactionType
{
    /**
     * Process the withdrawal transaction.
     *
     * @return Transaction
     */
    public function handle(): Transaction
    {
        return Transaction::create([
            'amount' => $this->get('amount'),
            'base_amount' => $this->get('amount'),
            'description' => $this->get('description'),
            'from_account_id' => $this->get('from_account_id'),
            'meta' => $this->buildMetaData(),
            ...$this->fixedValues(),
        ]);
    }

    /**
     * Build metadata with the required structure.
     *
     * @return array
     */
    protected function buildMetaData(): array
    {
        $baseMeta = array_merge($this->context->extra, $this->get('meta', []));

        $withdrawalMeta = [
            'recipient' => $this->get('recipient'),
            'delivery_type' => $this->get('delivery_type'),
            'delivery_address' => $this->get('delivery_address'),
            'delivery_schedule' => $this->get('delivery_schedule'),
            'denomination' => $this->get('denomination'),
        ];

        return array_merge($baseMeta, array_filter($withdrawalMeta));
    }

    /**
     * Set default fixed values.
     *
     * @return array
     */
    protected function fixedValues(): array
    {
        return [
            'type' => 'withdrawal',
            'status' => 'pending',
            'tracking_id' => $this->context->trackingId,
        ];
    }

    /**
     * Get validation rules.
     *
     * @return array
     */
    public static function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                function ($attribute, $value, $fail) {
                    if (isset($this) && method_exists($this, 'get')) {
                        $fromAccountId = $this->get('from_account_id');
                        if ($fromAccountId) {
                            $account = Account::find($fromAccountId);
                            if ($account && $account->balance < $value) {
                                $fail(__('validation.balance', [
                                    'attribute' => __("validation.attributes.$attribute")
                                ]));
                            }
                        }
                    }
                },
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
            ],

            'recipient' => [
                'required',
                'string',
                'max:255',
            ],
            'delivery_type' => [
                'required',
                'string',
                Rule::in(['deliver', 'pick_up']),
            ],
            'delivery_address' => [
                Rule::requiredIf(fn () => $this->get('delivery_type') === 'deliver'),
                'nullable',
                'string',
                'max:255',
            ],
            'delivery_schedule' => [
                'nullable',
                'string',
                'size:11',
            ],
            'denomination' => [
                'nullable',
                'numeric',
                Rule::in([500, 200, 100, 50, 20]),
            ],

            'meta' => [
                'nullable',
                'array',
            ],
        ];
    }
}
