<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UniqueFileHash implements ValidationRule
{
    protected string $table;
    protected string $column;
    protected string $algo;

    public function __construct(string $table, string $column = 'hash', string $algo = 'sha256')
    {
        if (! in_array($algo, hash_algos(), true)) {
            throw new InvalidArgumentException("Hash algorithm {$algo} is not supported.");
        }

        $this->table = $table;
        $this->column = $column;
        $this->algo = $algo;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hash = hash_file($this->algo, $value->getRealPath());

        $exists = DB::table($this->table)
            ->where($this->column, $hash)
            ->exists();

        if ($exists) {
            $fail(trans('validation.unique_file_hash', [
                'attribute' => $attribute,
                'algo'      => $this->algo,
            ]));
        }
    }

    public function messages(): array
    {
        return [
            'payments.*.file.unique_file_hash' => __('messages.payment.unique_file_hash'),
        ];
    }
}
