<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use League\Csv\Reader;
use League\Csv\CharsetConverter;

class BanorteParser extends BaseParser
{
    /**
     * Parses Banorte CSV content with English headers
     *
     * @param string $fileContent
     * @return Transaction[]
     */
    public function parse(string $fileContent): array
    {
        try {
            $csv = Reader::fromString($fileContent);
            $csv->setDelimiter('|');

            CharsetConverter::addTo($csv, 'Windows-1252', 'UTF-8');

            $records = $csv->getRecords();

            $headers = null;
            $transactions = [];

            foreach ($records as $index => $record) {

                if ($index === 0) {
                    $spanishHeaders = array_map(fn($h) => trim($h), $record);
                    $spanishHeaders = array_map(fn($h) => $this->cleanHeader($h), $spanishHeaders);
                    $headers = array_map(fn($h) => $this->mapHeaderToEnglish($h), $spanishHeaders);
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

    /**
     * Clean header from special characters
     *
     * @param string $header
     * @return string
     */
    private function cleanHeader(string $header): string
    {
        return trim($header);
    }

    /**
     * Maps Spanish headers to English
     *
     * @param string $spanishHeader
     * @return string
     */
    private function mapHeaderToEnglish(string $spanishHeader): string
    {
        $headerMap = [
            'Cuenta' => 'account',
            'Fecha De Operación' => 'operationDate',
            'Fecha' => 'date',
            'Referencia' => 'reference',
            'Descripción' => 'description',
            'Cod. Transac' => 'transactionCode',
            'Sucursal' => 'branch',
            'Depósitos' => 'deposits',
            'Retiros' => 'withdrawals',
            'Saldo' => 'balance',
            'Movimiento' => 'transaction',
            'Descripción Detallada' => 'detailedDescription'
        ];

        return $headerMap[$spanishHeader] ?? $spanishHeader;
    }

    /**
     * Parses a single transaction record with English headers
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
        $deposits = $this->parseCurrency($record['deposits'] ?? '');
        $withdrawals = $this->parseCurrency($record['withdrawals'] ?? '');
        $balance = $this->parseCurrency($record['balance'] ?? '');

        // Corregir la lógica del amount
        $amount = 0.0;
        $type = 'debit';

        if ($deposits > 0) {
            $amount = $deposits;
            $type = 'credit';
        } elseif ($withdrawals > 0) {
            $amount = -$withdrawals;
            $type = 'debit';
        }

        $extractedData = $this->extractFromDetailedDescription($record['detailedDescription'] ?? '');

        $accountNumber = isset($record['account']) ? str_pad($record['account'], 11, '0', STR_PAD_LEFT) : '';

        return new Transaction([
            'date' => $date,
            'type' => $type,
            'amount' => $amount,
            'balance' => $balance,
            'reference' => $record['reference'] ?? '',
            'accountNumber' => $accountNumber,
            'description' => $extractedData['actualDescription'] ?? trim($record['description']),
            'beneficiary' => $extractedData['beneficiary'] ?? null,
            'trackingKey' => $extractedData['trackingKey'] ?? null,
            'time' => $extractedData['time'] ?? '',
            'rfc' => $extractedData['rfc'] ?? '',
            'concept' => $extractedData['concept'] ?? '',
            'bank' => [
                'id' => '072',
                'code' => '40072',
                'name' => 'BANORTE',
            ],
            'raw' => $record,
        ]);
    }

    /**
     * Extracts structured data from the detailed description field
     *
     * @param string $detailedDescription
     * @return array<string, mixed>
     */
    private function extractFromDetailedDescription(string $detailedDescription): array
    {
        $result = [
            'beneficiary' => null,
            'trackingKey' => null,
            'time' => null,
            'rfc' => null,
            'concept' => null,
            'actualDescription' => null,
            'rawDescription' => $detailedDescription
        ];

        try {
            if (empty($detailedDescription)) {
                return $result;
            }

            if (str_contains($detailedDescription, 'SPEI RECIBIDO')) {
                $extracted = $this->extractSpeiReceived($detailedDescription);
                $result = array_merge($result, $extracted);
            }
            else if (str_contains($detailedDescription, 'COMPRA ORDEN DE PAGO SPEI') ||
                str_contains($detailedDescription, 'BEM SPEI')) {
                $extracted = $this->extractSpeiSent($detailedDescription);
                $result = array_merge($result, $extracted);
            }
            else if (str_contains($detailedDescription, 'COMPENSACION DESFASE SPEI')) {
                $extracted = $this->extractCompensation($detailedDescription);
                $result = array_merge($result, $extracted);
            }

        } catch (\Exception $error) {
            return $result;
        }

        return $result;
    }

    /**
     * Extracts information from SPEI received transactions
     *
     * @param string $description
     * @return array<string, mixed>
     */
    private function extractSpeiReceived(string $description): array
    {
        $result = [
            'beneficiary' => null,
            'trackingKey' => null,
            'time' => null,
            'rfc' => null,
            'concept' => null,
            'actualDescription' => 'SPEI Recibido'
        ];

        if (preg_match('/DEL CLIENTE\s+([^,]+),/', $description, $matches)) {
            $result['beneficiary'] = trim($matches[1]);
        }

        if (preg_match('/CVE RAST:\s*([^,\s]+)/', $description, $matches)) {
            $result['trackingKey'] = trim($matches[1]);
        }

        if (preg_match('/HR LIQ:\s*(\d{2}:\d{2}:\d{2})/', $description, $matches)) {
            $result['time'] = $matches[1];
        }

        if (preg_match('/RFC\s+([A-Z&Ñ]{3,4}[0-9]{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A]),/', $description, $matches)) {
            $result['rfc'] = trim($matches[1]);
        }

        if (preg_match('/CONCEPTO:\s*([^,]+),/', $description, $matches)) {
            $result['concept'] = trim($matches[1]);
        }

        $parts = [];
        if (!empty($result['concept'])) {
            $parts[] = $result['concept'];
        }
        if (!empty($result['beneficiary'])) {
            $parts[] = $result['beneficiary'];
        }

        if (!empty($parts)) {
            $result['actualDescription'] = 'SPEI Recibido: ' . implode(' - ', $parts);
        }

        return $result;
    }

    /**
     * Extracts information from SPEI sent transactions
     *
     * @param string $description
     * @return array<string, mixed>
     */
    private function extractSpeiSent(string $description): array
    {
        $result = [
            'beneficiary' => null,
            'trackingKey' => null,
            'time' => null,
            'rfc' => null,
            'concept' => null,
            'actualDescription' => 'SPEI Enviado'
        ];

        if (preg_match('/BENEF:([^,\(]+)/', $description, $matches)) {
            $result['beneficiary'] = trim($matches[1]);
        }

        if (preg_match('/CVE RASTREO:\s*([^,\s]+)/', $description, $matches)) {
            $result['trackingKey'] = trim($matches[1]);
        }

        if (preg_match('/HORA LIQ:\s*(\d{2}:\d{2}:\d{2})/', $description, $matches)) {
            $result['time'] = $matches[1];
        }

        if (preg_match('/RFC:\s*([A-Z&Ñ]{3,4}[0-9]{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A]),/', $description, $matches)) {
            $result['rfc'] = trim($matches[1]);
        }

        if (preg_match('/TRANSFERENCIA,?\s*([^,]+)?/', $description, $matches)) {
            $result['concept'] = isset($matches[1]) ? trim($matches[1]) : 'Transferencia';
        } else {
            $result['concept'] = 'Transferencia';
        }

        $parts = [];
        if (!empty($result['concept'])) {
            $parts[] = $result['concept'];
        }
        if (!empty($result['beneficiary'])) {
            $parts[] = $result['beneficiary'];
        }

        if (!empty($parts)) {
            $result['actualDescription'] = 'SPEI Enviado: ' . implode(' - ', $parts);
        }

        return $result;
    }

    /**
     * Extracts information from compensation transactions
     *
     * @param string $description
     * @return array<string, mixed>
     */
    private function extractCompensation(string $description): array
    {
        $result = [
            'trackingKey' => null,
            'actualDescription' => 'Compensación SPEI'
        ];

        if (preg_match('/RASTREO\s*:,\s*([^,\s]+)/', $description, $matches)) {
            $result['trackingKey'] = trim($matches[1]);
        }

        return $result;
    }

    /**
     * Parses currency format with dollar sign and commas
     *
     * @param string $str
     * @return float
     */
    private function parseCurrency(string $str): float
    {
        if (empty($str) || trim($str) === '' || $str === '$0.00') {
            return 0.0;
        }

        $cleanStr = str_replace(['$', ','], '', trim($str));
        return floatval($cleanStr) ?: 0.0;
    }

    /**
     * Converts DD/MM/YYYY to YYYY-MM-DD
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
        return sprintf('%s-%s-%s',
            $year,
            str_pad($month, 2, '0', STR_PAD_LEFT),
            str_pad($day, 2, '0', STR_PAD_LEFT)
        );
    }
}
