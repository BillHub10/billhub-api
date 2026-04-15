<?php

namespace App\Support\BankTransaction;

class Transaction
{
    public string $date;
    public ?string $time;
    public string $type;
    public float $amount;
    public float $balance;
    public string $description;
    public string $reference;
    public array $bank;
    public ?string $accountNumber;
    public ?string $beneficiary;
    public ?string $trackingKey;
    public ?string $extra;
    public ?array  $raw;

    /**
     * Transaction constructor.
     *
     * @param array{
     *     date: string,
     *     time?: string|null,
     *     type: string,
     *     amount: float,
     *     balance: float,
     *     description: string,
     *     reference: string,
     *     bank: string,
     *     accountNumber?: string|null,
     *     beneficiary?: string|null,
     *     trackingKey?: string|null,
     *     extra?: string|null,
     *     raw?: array|null
     * } $data
     */
    public function __construct(array $data)
    {
        $this->date          = $data['date'];
        $this->time          = $data['time'] ?? null;
        $this->type          = $data['type'];
        $this->amount        = $data['amount'];
        $this->balance       = $data['balance'];
        $this->description   = $data['description'];
        $this->reference     = $data['reference'];
        $this->bank          = $data['bank'];
        $this->accountNumber = $data['accountNumber'] ? str_pad($data['accountNumber'], 12, '0', STR_PAD_LEFT) : null;
        $this->beneficiary   = $data['beneficiary'] ?? null;
        $this->trackingKey   = $data['trackingKey'] ?? null;
        $this->extra         = $data['extra'] ?? null;
        $this->raw           = $data['raw'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
