<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;

abstract class BaseParser
{
    /**
     * Parse the raw content of a bank transaction file.
     *
     * @param string $fileContent The raw content of the file.
     * @return Transaction[] Array of Transaction objects
     */
    abstract public function parse(string $fileContent): array;
}
