<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use Exception;

class AfirmeParser extends BaseParser
{
    /**
     * Parses Afirme CSV content with English headers
     *
     * @param string $fileContent
     * @return Transaction[]
     */
    public function parse(string $fileContent): array
    {
        try {
            // Remove BOM character if present
            $fileContent = preg_replace('/^\xEF\xBB\xBF/', '', $fileContent);

            $rows = array_map(
                fn($line) => str_getcsv($line, ',', '"', '\\'),
                explode("\n", $fileContent)
            );

            if (empty($rows)) {
                return [];
            }

            $headers = $rows[0];
            // Clean headers from BOM and trim
            $headers = array_map(fn($h) => $this->cleanHeader($h), $headers);
            $mappedHeaders = array_map(fn($h) => $this->mapHeaderToEnglish($h), $headers);

            $transactions = [];

            // Reverse the rows to process from oldest to newest
            $dataRows = array_slice($rows, 1);

            foreach ($dataRows as $row) {
                if (count($row) !== count($mappedHeaders)) {
                    continue;
                }

                $record = array_combine($mappedHeaders, $row);

                // Apply trim to all record values and filter empty lines
                $record = array_map(fn($value) => trim($value), $record);
                if (empty(array_filter($record, fn($v) => $v !== ''))) {
                    continue;
                }

                // Convert numeric fields
                $record = $this->castNumericFields($record);

                $tx = $this->parseRow($record);
                if ($tx) {
                    $transactions[] = $tx;
                }
            }

            return $transactions;
        } catch (Exception $error) {
            error_log('Error parsing Afirme file: ' . $error->getMessage());
            return [];
        }
    }

    /**
     * Clean header from BOM and trim
     *
     * @param string $header
     * @return string
     */
    private function cleanHeader(string $header): string
    {
        // Remove BOM and other invisible characters
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        return trim($header);
    }

    /**
     * Convert numeric fields
     *
     * @param array $record
     * @return array
     */
    private function castNumericFields(array $record): array
    {
        $numericFields = ['debit', 'credit', 'balance'];

        foreach ($numericFields as $field) {
            if (isset($record[$field])) {
                $record[$field] = $this->parseNumber($record[$field]);
            }
        }

        return $record;
    }

    /**
     * Maps Spanish headers to English
     *
     * @param string $header
     * @return string
     */
    private function mapHeaderToEnglish(string $header): string
    {
        $map = [
            'Concepto' => 'description',
            'Fecha (DD/MM/AA)' => 'date',
            'Referencia' => 'reference',
            'Cargo' => 'debit',
            'Abono' => 'credit',
            'Saldo' => 'balance',
            'Cuenta' => 'account',
            'Código' => 'code',
            'No. Secuencia' => 'sequence',
        ];

        return $map[$header] ?? $header;
    }

    /**
     * Parses a single transaction record
     *
     * @param array<string, mixed> $record
     * @return Transaction|null
     */
    /**
     * Parses a single transaction record
     *
     * @param array<string, mixed> $record
     * @return Transaction|null
     */
    private function parseRow(array $record): ?Transaction
    {
        if (empty($record['date']) || empty($record['description'])) {
            return null;
        }

        $date = $this->formatDate($record['date']);
        $debit = $record['debit'] > 0 ? $record['debit'] : 0.0;
        $credit = $record['credit']  > 0 ? $record['credit'] : $debit;
        $balance = $record['balance'] ?? 0;
        $amount = $credit !== 0 ? $credit : -$debit;

        $extracted = $this->extractFromDescription($record['description']);

        $reference = $extracted['reference'] ?? $record['reference'] ?? '';

        $accountNumber = isset($record['account']) ? str_pad($record['account'], 11, '0', STR_PAD_LEFT) : '';

        $actualDescription = $this->buildActualDescription($record['description'], $extracted);

        return new Transaction([
            'date' => $date,
            'type' => $credit !== 0 ? 'credit' : 'debit',
            'amount' => $amount,
            'balance' => $balance,
            'reference' => $reference,
            'accountNumber' => $accountNumber,
            'description' => $actualDescription,
            'beneficiary' => $extracted['beneficiary'] ?? null,
            'trackingKey' => $extracted['trackingKey'] ?? null,
            'time' => $extracted['time'] ?? '',
            'bank' => [
                'id' => '062',
                'code' => '40062',
                'name' => 'AFIRME',
            ],
            'raw' => $record,
        ]);
    }

    /**
     * Extracts structured data from the description
     *
     * @param string $description
     * @return array<string, string|null>
     */
    private function extractFromDescription(string $description): array
    {
        $result = [
            'trackingKey'   => null,
            'reference'     => null,
            'time'          => null,
            'beneficiary'   => null,
            'rfc'           => null,
            'concept'       => null,
            'rawDescription'=> $description,
        ];

        try {
            if (preg_match('/RASTREO\s+([A-Z0-9]+)/', $description, $m)) {
                $result['trackingKey'] = $m[1];
            }

            if (preg_match('/REFERENCIA:\s*(\S+)/', $description, $m)) {
                $result['reference'] = $m[1];
            }

            if (preg_match('/HORA:\s*(\d{2}:\d{2}:\d{2})/', $description, $m)) {
                $result['time'] = $m[1];
            }

            if (preg_match('/RFC\s+([A-Z&Ñ]{3,4}[0-9]{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A])/', $description, $m)) {
                $result['rfc'] = $m[1];
            }

            if (preg_match('/CONCEPTO\s+(.+?)(?=\s+(RASTREO|REFERENCIA|HORA|RFC)|$)/', $description, $m)) {
                $result['concept'] = trim($m[1]);
            }

            if (preg_match('/HORA:\d{2}:\d{2}:\d{2}\s+(.+?)(?=\s+RFC\s+[A-Z]|$)/', $description, $m)) {
                $result['beneficiary'] = trim($m[1]);
            }

        } catch (Exception $e) {
        }

        return $result;
    }

    /**
     * Builds actual description from extracted data
     *
     * @param string $originalDescription
     * @param array<string, mixed> $extractedData
     * @return string
     */
    private function buildActualDescription(string $originalDescription, array $extractedData): string
    {
        // If we have a beneficiary from SPEI transaction, use that as description
        if (!empty($extractedData['beneficiary'])) {
            return $extractedData['beneficiary'];
        }

        // For non-SPEI transactions, try to extract meaningful description
        return $this->cleanDescription($originalDescription);
    }

    /**
     * Cleans description by removing technical parts
     *
     * @param string $description
     * @return string
     */
    private function cleanDescription(string $description): string
    {
        // For SPEI transactions, extract the main transaction description
        if (preg_match('/HORA:\d{2}:\d{2}:\d{2}\s+(SPEI\s+(?:RECIBIDO|ENVIADO).+?)(?:\s+DE\s+LA\s+CTA\s+CLABE|\s+RFC|\s+CONCEPTO|\s*$)/', $description, $matches)) {
            return trim($matches[1]);
        }

        // For non-SPEI transactions, clean technical parts
        $cleanDescription = $description;
        $cleanDescription = preg_replace('/RASTREO\s+[A-Z0-9]+\s+/', '', $cleanDescription);
        $cleanDescription = preg_replace('/REFERENCIA:\S+\s+/', '', $cleanDescription);
        $cleanDescription = preg_replace('/HORA:\d{2}:\d{2}:\d{2}\s+/', '', $cleanDescription);
        $cleanDescription = preg_replace('/DE\s+LA\s+CTA\s+CLABE\s+\d+/', '', $cleanDescription);
        $cleanDescription = preg_replace('/RFC\s+[A-Z&Ñ]{3,4}[0-9]{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A]/', '', $cleanDescription);
        $cleanDescription = preg_replace('/CONCEPTO\s+.+$/', '', $cleanDescription);

        return trim(preg_replace('/\s+/', ' ', $cleanDescription));
    }

    /**
     * Parses number with commas
     *
     * @param string $str
     * @return float
     */
    private function parseNumber(string $str): float
    {
        if (empty($str) || trim($str) === '') {
            return 0.0;
        }

        $cleanStr = str_replace(',', '', trim($str));
        return floatval($cleanStr) ?: 0.0;
    }

    /**
     * Converts DD/MM/YY or DD/MM/YYYY to YYYY-MM-DD
     *
     * @param string $input
     * @return string
     */
    private function formatDate(string $input): string
    {
        $parts = explode('/', $input);
        if (count($parts) !== 3) {
            return $input;
        }

        [$day, $month, $year] = $parts;
        $fullYear = strlen($year) === 2 ? "20{$year}" : $year;

        return sprintf('%s-%s-%s',
            $fullYear,
            str_pad($month, 2, '0', STR_PAD_LEFT),
            str_pad($day, 2, '0', STR_PAD_LEFT)
        );
    }
}
