<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use Exception;
use League\Csv\Reader;
use League\Csv\CharsetConverter;

class BanBajioParser extends BaseParser
{
    public function parse(string $fileContent): array
    {
        try {
            $csv = Reader::fromString($fileContent);
            $csv->setDelimiter(',');

            CharsetConverter::addTo($csv, 'Windows-1252', 'UTF-8');

            $records = $csv->getRecords();
            $transactions = [];

            foreach ($records as $record) {
                $tx = $this->parseRow($record);
                if ($tx) {
                    $transactions[] = $tx;
                }
            }

            return array_reverse($transactions);

        } catch (Exception $e) {
            return [];
        }
    }

    private function parseRow(array $record): ?Transaction
    {
        if (empty($record[1]) || empty($record[4])) {
            return null;
        }

        $date = $this->formatDate($record[1]);
        $debit = $this->parseNumber($record[6] ?? '0');
        $credit = $this->parseNumber($record[7] ?? '0');
        $balance = $this->parseNumber($record[8] ?? '0');
        $amount = $credit > 0 ? $credit : -$debit;

        $extractedData = $this->extractFromDescription($record[4]);

        $accountNumber = $record[0] ?? '';

        return new Transaction([
            'date' => $date,
            'time' => $extractedData['hour'] ?? '',
            'type' => $credit !== 0 ? 'credit' : 'debit',
            'amount' => $amount,
            'balance' => $balance,
            'reference' => trim($extractedData['reference'] ?? $record[3] ?? ''),
            'accountNumber' => $accountNumber,
            'description' => $extractedData['actualDescription'] ?? trim($record[4]),
            'beneficiary' => $extractedData['beneficiary'] ?? null,
            'trackingKey' => $extractedData['trackingKey'] ?? null,
            'rfc' => $extractedData['rfc'] ?? null,
            'concept' => $extractedData['concept'] ?? null,
            'bank' => [
                'id' => '030',
                'code' => '40030',
                'name' => 'BAJIO',
            ],
            'raw' => $record,
        ]);
    }

    private function extractFromDescription(string $description): array
    {
        $result = [
            'trackingKey' => null,
            'reference' => null,
            'hour' => null,
            'beneficiary' => null,
            'rfc' => null,
            'concept' => null,
            'actualDescription' => trim($description),
            'rawDescription' => $description
        ];

        try {
            if (preg_match('/Clave de Rastreo:\s*(\S+)/', $description, $matches)) {
                $result['trackingKey'] = trim($matches[1]);
            } elseif (preg_match('/Clave de Rastreo:\s*([A-Z0-9]+)/', $description, $matches)) {
                $result['trackingKey'] = trim($matches[1]);
            }

            if (preg_match('/Referencia:\s*([^|]+)/', $description, $matches)) {
                $result['reference'] = trim($matches[1]);
            } elseif (preg_match('/Número de Referencia:\s*([^|]+)/', $description, $matches)) {
                $result['reference'] = trim($matches[1]);
            }

            if (preg_match('/Hora:\s*(\d{2}:\d{2}:\d{2})/', $description, $matches)) {
                $result['hour'] = trim($matches[1]);
            }

            if (preg_match('/RFC Ordenante:\s*([A-Z&Ñ]{3,4}[0-9]{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A])/', $description, $matches)) {
                $result['rfc'] = trim($matches[1]);
            } elseif (preg_match('/RFC Beneficiario:\s*([^|]+)/', $description, $matches)) {
                $result['rfc'] = trim($matches[1]);
            }

            if (preg_match('/Concepto del Pago:\s*([^|]+)/', $description, $matches)) {
                $result['concept'] = trim($matches[1]);
            }

            if (str_contains($description, 'SPEI Recibido:')) {
                if (preg_match('/Ordenante:\s*([^|]+?)\s+Cuenta Ordenante:/', $description, $matches)) {
                    $result['beneficiary'] = trim($matches[1]);
                }
            } elseif (str_contains($description, 'SPEI Enviado:')) {
                if (preg_match('/Beneficiario:\s*([^|]+?)\s+Cuenta Beneficiario:/', $description, $matches)) {
                    $result['beneficiary'] = trim($matches[1]);
                }
            }

            $result['actualDescription'] = $this->buildActualDescription($description, $result);

        } catch (Exception $error) {
            return $result;
        }

        return $result;
    }

    private function buildActualDescription(string $originalDescription, array $extractedData): string
    {
        if (str_contains($originalDescription, 'SPEI Recibido:')) {
            $parts = [];
            if (!empty($extractedData['beneficiary'])) {
                $parts[] = $extractedData['beneficiary'];
            }
            return !empty($parts) ? 'SPEI Recibido: ' . implode(' - ', $parts) : 'SPEI Recibido';
        }

        if (str_contains($originalDescription, 'SPEI Enviado:')) {
            $parts = [];
            if (!empty($extractedData['beneficiary'])) {
                $parts[] = $extractedData['beneficiary'];
            }
            return !empty($parts) ? 'SPEI Enviado: ' . implode(' - ', $parts) : 'SPEI Enviado';
        }

        if (str_contains($originalDescription, 'Comisión') || str_contains($originalDescription, 'IVA Comisión')) {
            if (preg_match('/(Comisión[^|]+)/', $originalDescription, $matches)) {
                return trim($matches[1]);
            }
            $parts = explode('|', $originalDescription);
            return trim($parts[0] ?? $originalDescription);
        }

        $parts = explode('|', $originalDescription);
        return trim($parts[0] ?? $originalDescription);
    }

    private function parseNumber(string $str): float
    {
        if (empty($str) || trim($str) === '') {
            return 0.0;
        }

        $cleanStr = str_replace(['"', "'", ','], '', trim($str));
        return floatval($cleanStr) ?: 0.0;
    }

    private function formatDate(string $input): string
    {
        $parts = explode('/', $input);
        if (count($parts) === 3) {
            $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
            $month = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
            $year = $parts[2];
            return "{$year}-{$month}-{$day}";
        }
        return $input;
    }
}
