<?php

namespace App\Support\BankTransaction\Parsers;

use Exception;

class ParserFactory
{
    /**
     * Return matching parser.
     *
     * @param string $bankName
     * @return BaseParser
     * @throws Exception
     */
    public static function forBank(string $bankName): BaseParser
    {
        return match(strtolower($bankName)) {
            'afirme' => new AfirmeParser(),
            'banbajio' => new BanBajioParser(),
            'banorte' => new BanorteParser(),
            'banregio' => new BanregioParser(),
            'bbva' => new BbvaParser(),
            //'hsbc' => new HsbcParser(),
            'santander' => new SantanderParser(),
            'scotiabank' => new ScotiabankParser(),
            default => throw new Exception("No parser available for bank: {$bankName}"),
        };
    }
}
