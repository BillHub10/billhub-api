<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use League\Csv\Reader;
use League\Csv\CharsetConverter;

class BbvaParser extends BaseParser
{
    public function parse(string $fileContent): array
    {
        try {
            $csv = Reader::fromString($fileContent);
            $csv->setDelimiter("\t");

            CharsetConverter::addTo($csv, 'UTF-8', 'UTF-8');

            $headers = null;
            $transactions = [];

            foreach ($csv->getRecords() as $index => $record) {
                if ($index === 0) {
                    $spanishHeaders = array_map(fn($h) => trim($h), $record);
                    $headers = array_map(fn($h) => $this->mapHeaderToEnglish($h), $spanishHeaders);
                    continue;
                }

                if (!$headers || count($record) !== count($headers)) {
                    continue;
                }

                $recordData = [];
                foreach ($headers as $index => $header) {
                    $recordData[$header] = $record[$index] ?? '';
                }

                $tx = $this->parseRow($recordData);
                if ($tx) {
                    $transactions[] = $tx;
                }
            }

            return $transactions;

        } catch (\Exception $e) {
            return [];
        }
    }

    private function mapHeaderToEnglish(string $spanishHeader): string
    {
        $headerMap = [
            'Día' => 'date',
            'Concepto / Referencia' => 'description',
            'Concepto' => 'description',
            'cargo' => 'debit',
            'Abono' => 'credit',
            'Saldo' => 'balance'
        ];

        return $headerMap[$spanishHeader] ?? $spanishHeader;
    }

    private function parseRow(array $record): ?Transaction
    {
        if (empty($record['date']) || empty($record['description'])) {
            return null;
        }

        $date = $this->formatDate($record['date']);
        $debit = $this->parseNumber($record['debit'] ?? '');
        $credit = $this->parseNumber($record['credit'] ?? '');
        $balance = $this->parseNumber($record['balance'] ?? '');
        $amount = $credit > 0 ? $credit : -$debit;

        return new Transaction([
            'date' => $date,
            'type' => $credit > 0 ? 'credit' : 'debit',
            'amount' => $amount,
            'balance' => $balance,
            'reference' => $this->extractReference($record['description']),
            'accountNumber' => '',
            'description' => trim($record['description']),
            'bank' => [
                'id' => '012',
                'code' => '40012',
                'name' => 'BBVA MEXICO',
            ],
            'raw' => $record,
        ]);
    }

    private function extractReference(string $description): string
    {
        if (preg_match('/\/(\d{10,})/', $description, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function parseNumber(string $str): float
    {
        if (empty($str) || trim($str) === '') {
            return 0.0;
        }

        $cleanStr = str_replace(',', '', trim($str));
        return floatval($cleanStr) ?: 0.0;
    }

    private function formatDate(string $input): string
    {
        $parts = explode('-', $input);
        if (count($parts) === 3) {
            $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
            $month = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
            $year = $parts[2];
            return "{$year}-{$month}-{$day}";
        }
        return $input;
    }
}
