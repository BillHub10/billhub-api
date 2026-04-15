<?php

namespace App\Support\Transaction;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use App\Support\Transaction\Types\{
    DepositTransaction,
    TransferTransaction,
    WithdrawalTransaction
};
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use App\Models\Transaction;

class TransactionFactory
{
    /**
     * Create a single transaction and return it.
     *
     * @param string $type
     * @param array $data
     * @param TransactionContext|null $context
     * @param bool $validate
     * @return Transaction
     * @throws ValidationException
     */
    public static function make(string $type, array $data, ?TransactionContext $context = null, bool $validate = false): Transaction
    {
        $context ??= new TransactionContext(Str::uuid()->toString());

        return match ($type) {
            'deposit'    => (new DepositTransaction($context, $data, $validate))->process(),
            'transfer'   => (new TransferTransaction($context, $data, $validate))->process(),
            'withdrawal' => (new WithdrawalTransaction($context, $data, $validate))->process(),
            'dispersion' => self::dispersion($data),
            default      => throw new InvalidArgumentException("Unsupported transaction type: $type"),
        };
    }

    /**
     * Create a dispersion batch and return a collection of transactions.
     *
     * @param array $transactions
     * @return Collection
     */
    public static function dispersion(array $transactions): Collection
    {
        $context = new TransactionContext(Str::uuid()->toString(), ['is_dispersion' => true]);

        return collect($transactions)->map(fn($tx) => self::make($tx['type'], $tx, $context, true));
    }
}
