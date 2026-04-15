<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use Exception;

class ScotiabankParser extends BaseParser
{
    public function parse(string $fileContent): array
    {
        $lines = array_map('trim', explode("\n", $fileContent));
        $lines = array_filter($lines, function($line) {
            return $line && $this->looksLikeTransaction($line);
        });

        $transactions = [];
        foreach ($lines as $line) {
            $tx = $this->parseRow($line);
            if ($tx) {
                $transactions[] = $tx;
            }
        }

        return $transactions;
    }

    private function parseRow(string $line): ?Transaction
    {
        try {
            $segments = [
                'recordType' => substr($line, 0, 6),
                'accountNumber' => substr($line, 6, 20),
                'date' => substr($line, 26, 10),
                'reference' => substr($line, 36, 10),
                'amount' => substr($line, 46, 17),
                'operationType' => substr($line, 63, 5),
                'balance' => substr($line, 68, 17),
                'description' => substr($line, 135, 30),
                'extra' => substr($line, 85),
            ];

            if ($segments['recordType'] !== 'CHQMXN') {
                return null;
            }

            $date = $this->formatDate($segments['date']);
            $amount = $this->parseNumber($segments['amount']);
            $balance = $this->parseNumber($segments['balance']);
            $type = str_contains(strtolower($segments['operationType']), 'abono') ? 'credit' : 'debit';

            $descriptionInfo = $this->extractFromDescription($line);

            return new Transaction([
                'date' => $date,
                'type' => $type,
                'amount' => $type === 'credit' ? $amount : -$amount,
                'balance' => $balance,
                'reference' => trim($segments['reference']),
                'accountNumber' => ltrim(trim($segments['accountNumber']), '0') ?: null,
                'description' => trim($segments['description']),
                'beneficiary' => $descriptionInfo['beneficiary'],
                'trackingKey' => $descriptionInfo['trackingKey'],
                'time' => $descriptionInfo['time'],
                'bank' => [
                    'id' => '044',
                    'code' => '40044',
                    'name' => 'SCOTIABANK',
                ],
                'raw' => ['segments' => $segments, 'descriptionInfo' => $descriptionInfo],
            ]);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Extracts structured data from the description line
     *
     * @param string $line
     * @return array<string, string|null>
     */
    private function extractFromDescription(string $line): array
    {
        $description = trim(substr($line, 195));
        $description = trim(preg_replace('/^\d+/', ' ', $description));

        $result = [
            'type' => null,
            'time' => null,
            'concept' => null,
            'actualDescription' => null,
            'date' => null,
            'trackingKey' => null,
            'beneficiary' => null,
            'originator' => null,
            'clabe' => null,
            'folio' => null,
            'raw' => $description,
        ];

        if (empty($description)) {
            return $result;
        }

        if (preg_match('/(\d{2}:\d{2}:\d{2})/', $description, $matches)) {
            $result['time'] = $matches[1];
        }

        if (strpos($description, 'Fecha Operacion:') !== false) {
            $result['type'] = 'cargo';

            if (preg_match('/Fecha Operacion:\s*([0-9]{2}\/[A-Z]{3})/', $description, $m)) {
                $result['date'] = $m[1];
            }

            if (preg_match('/(.{30})Fecha Operacion:/', $description, $m)) {
                $result['trackingKey'] = $m[1];
            }

            if (preg_match(
                '/Fecha Operacion:\s*[0-9]{2}\/[A-Z]{3}(.+?)\/([0-9]{18})([0-9]{10})/',
                $description,
                $m
            )) {
                $beneficiary = trim($m[1]);
                $result['beneficiary'] = preg_replace('/\s+/', ' ', $beneficiary);
                $result['clabe'] = $m[2];
                $result['folio'] = $m[3];
            }

            return $result;
        }

        if (strpos($description, 'Fecha de Abono:') !== false) {
            $result['type'] = 'abono';

            $trackingPatterns = [
                '/(MBAN\d{20})/',
                '/(BNET\d{20})/',
                '/([A-Z0-9]{4}APR[12]\d+)/',
                '/(241\d{12}\d+)/',
                '/(\d{20,30})/'
            ];

            foreach ($trackingPatterns as $pattern) {
                if (preg_match($pattern, $description, $matches)) {
                    $result['trackingKey'] = $matches[1];
                    break;
                }
            }

            if (preg_match('/^(.*?)\/?[A-Z ]*Fecha de Abono:/', $line, $m)) {
                $originator = trim($m[1]);
                $originator = preg_replace('/\s+/', ' ', $originator);
                $result['originator'] = $originator;
            }

            if (preg_match('/Fecha de Abono:\s*([0-9]+\/[A-Z]{3})/', $description, $m)) {
                $result['date'] = $m[1];
            }

            if (preg_match(
                '/Fecha de Abono:\s*[0-9]+\/[A-Z]{3}\s*([A-Z0-9]{10,40})/',
                $description,
                $m
            )) {
                $result['trackingKey'] = $m[1];
            }

            if (preg_match(
                '/Fecha de Abono:\s*[0-9]+\/[A-Z]{3}[A-Z0-9]{10,40}(.+?)\/([0-9]{18})([0-9]{10})/',
                $description,
                $m
            )) {
                $beneficiary = trim($m[1]);
                $result['beneficiary'] = preg_replace('/\s+/', ' ', $beneficiary);
                $result['clabe'] = $m[2];
                $result['folio'] = $m[3];
            }

            return $result;
        }

        return $result;
    }

    private function looksLikeTransaction(string $line): bool
    {
        return str_starts_with($line, 'CHQMXN');
    }

    private function parseNumber(string $str): float
    {
        if (empty($str) || trim($str) === '') {
            return 0.0;
        }

        $cleanStr = ltrim(trim($str), '0');
        return floatval($cleanStr) ?: 0.0;
    }

    private function formatDate(string $input): string
    {
        if (strlen($input) !== 10) {
            return $input;
        }

        return str_replace('/', '-', $input);
    }
}
