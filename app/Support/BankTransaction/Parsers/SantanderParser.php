<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use League\Csv\Reader;
use League\Csv\CharsetConverter;

class SantanderParser extends BaseParser
{
    public function parse(string $fileContent): array
    {
        try {
            $lines = array_map('trim', explode("\n", $fileContent));

            $headerIndex = -1;
            foreach ($lines as $i => $line) {
                if (str_starts_with($line, 'Cuenta,Fecha,Hora,Sucursal,Descripcion,Cargo/Abono')) {
                    $headerIndex = $i;
                    break;
                }
            }

            if ($headerIndex === -1) {
                return [];
            }

            $csvContent = implode("\n", array_slice($lines, $headerIndex));

            $csv = Reader::fromString($csvContent);
            $csv->setDelimiter(',');
            CharsetConverter::addTo($csv, 'UTF-8', 'UTF-8');

            $csv->setHeaderOffset(0);

            $records = $csv->getRecords();

            $transactions = [];

            foreach ($records as $record) {
                $record = $this->normalizeRecord($record);

                $tx = $this->parseRow($record);
                if ($tx) {
                    $transactions[] = $tx;
                }
            }

            return $transactions;

        } catch (\Throwable $e) {
            return [];
        }
    }

    private function parseRow(array $record): ?Transaction
    {
        if (empty($record['Fecha']) || empty($record['Descripcion'])) {
            return null;
        }

        $date = $this->formatDate(trim($record['Fecha'], "'"));
        $time = trim($record['Hora'] ?? '');
        $sign = trim($record['Cargo/Abono']);
        $amountValue = $this->parseCurrency($record['Importe'] ?? '');
        $balance = $this->parseCurrency($record['Saldo'] ?? '');

        $amount = $sign === '+' ? $amountValue : -$amountValue;
        $type = $sign === '+' ? 'credit' : 'debit';

        $description = trim($record['Concepto'] ?: $record['Descripcion']);

        return new Transaction([
            'date' => $date,
            'time' => $time,
            'type' => $type,
            'amount' => $amount,
            'balance' => $balance,
            'reference' => trim($record['Referencia'] ?? ''),
            'accountNumber' => trim($record['Cuenta'] ?? '', "'"),
            'description' => $description,
            'beneficiary' => trim($record['Nombre Beneficiario'] ?? '') ?: null,
            'rfc' => trim($record['RFC Beneficiario'] ?? '') ?: null,
            'trackingKey' => trim($record['Clave de Rastreo'] ?? '') ?: null,
            'bank' => [
                'id' => '014',
                'code' => '40014',
                'name' => 'SANTANDER',
            ],
            'raw' => $record,
        ]);
    }

    private function parseCurrency(string $value): float
    {
        if ($value === '' || $value === null) {
            return 0.0;
        }

        $clean = str_replace(["'", '"', ',', '$'], '', trim($value));
        return (float) $clean ?: 0.0;
    }

    private function formatDate(string $input): string
    {
        if (strlen($input) !== 8) {
            return $input;
        }

        $day = substr($input, 0, 2);
        $month = substr($input, 2, 2);
        $year = substr($input, 4, 4);

        return "{$year}-{$month}-{$day}";
    }

    /**
     * Remove the leading single quote from all string values in a record.
     *
     * @param array $record
     * @return array
     */
    private function normalizeRecord(array $record): array
    {
        foreach ($record as $key => $value) {
            if (is_string($value) && str_starts_with($value, "'")) {
                $record[$key] = trim(ltrim($value, "'"));
            }
        }

        return $record;
    }
}
