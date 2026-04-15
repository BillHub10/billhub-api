<?php

namespace App\Support\Transaction\Types;

use App\Models\Transaction;
use Illuminate\Validation\Rule;

class DepositTransaction extends TransactionType
{
    /**
     * Process the deposit transaction.
     *
     * @return Transaction
     */
    public function handle(): Transaction
    {
        return Transaction::create([
            'amount' => $this->get('amount'),
            'base_amount' => $this->get('base_amount'),
            'description' => $this->get('description'),
            'to_account_id' => $this->get('to_account_id'),
            'is_commission' => $this->get('is_commission', false),
            'commission_type' => $this->get('commission_type'),
            'commission_base' => $this->get('commission_base'),
            'commission_value' => $this->get('commission_value', 0),
            'meta' => array_merge($this->context->extra, $this->get('meta', [])),
            ...$this->fixedValues(),
        ]);
    }

    /**
     * Set default fixed values.
     *
     * @return string[]
     */
    protected function fixedValues(): array
    {
        return [
            'type' => 'deposit',
            'status' => 'completed',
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
            'amount' => 'required|numeric|min:0.01',
            'base_amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
            'to_account_id' => 'required|exists:accounts,id',
            'is_commission' => 'required|boolean',
            'commission_type' => [
                'required_if:is_commission,true',
                'nullable',
                Rule::in(Transaction::$commissionTypes),
            ],
            'commission_base' => [
                'required_if:is_commission,true',
                'nullable',
                Rule::in(Transaction::$commissionBases),
            ],
            'commission_value' => [
                'required_if:is_commission,true',
                'nullable',
                'numeric',
                'min:0',
            ],
            'meta' => 'nullable|array',
        ];
    }
}
