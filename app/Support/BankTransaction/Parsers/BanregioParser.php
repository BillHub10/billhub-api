<?php

namespace App\Support\BankTransaction\Parsers;

use App\Support\BankTransaction\Transaction;
use League\Csv\Reader;
use League\Csv\CharsetConverter;

class BanregioParser extends BaseParser
{
    public function parse(string $fileContent): array
    {
        try {
            $lines = array_map('trim', explode("\n", $fileContent));

            $dataStartIndex = -1;
            foreach ($lines as $i => $line) {
                if (str_starts_with($line, 'Fecha,Descripción,Referencia,Cargo,Abonos,Saldo,Clasificación')) {
                    $dataStartIndex = $i + 1;
                    break;
                }
            }

            if ($dataStartIndex === -1) {
                return [];
            }

            $transactionLines = array_slice($lines, $dataStartIndex);
            $transactionLines = array_filter($transactionLines, function($line) {
                return $line &&
                    !str_contains($line, 'Saldo Inicial') &&
                    !str_contains($line, 'Estado de Cuenta') &&
                    str_contains($line, ',');
            });

            $transactionData = implode("\n", $transactionLines);

            $csv = Reader::fromString($transactionData);
            $csv->setDelimiter(',');

            CharsetConverter::addTo($csv, 'UTF-8', 'UTF-8');

            $csv->setHeaderOffset(null);
            $records = $csv->getRecords(['date', 'description', 'reference', 'debit', 'credit', 'balance', 'classification']);

            $accountInfo = $this->extractAccountInfo($lines);
            $accountNumber = $accountInfo['accountNumber'] ?? null;

            $transactions = [];
            foreach ($records as $record) {
                $tx = $this->parseRow($record, $accountNumber);
                if ($tx) {
                    $transactions[] = $tx;
                }
            }

            return $transactions;

        } catch (\Exception $e) {
            return [];
        }
    }

    private function extractAccountInfo(array $lines): array
    {
        $accountInfo = [
            'accountNumber' => '',
            'clabe' => '',
            'accountName' => '',
            'rfc' => '',
            'address' => '',
            'period' => ''
        ];

        foreach (array_slice($lines, 0, 15) as $line) {
            if (str_contains($line, 'CUENTA:')) {
                $parts = explode('CUENTA:', $line);
                $accountInfo['accountNumber'] = trim(explode(',', $parts[1] ?? '')[0]);
            }
            if (str_contains($line, 'CLABE:')) {
                $parts = explode('CLABE:', $line);
                $accountInfo['clabe'] = trim(explode(',', $parts[1] ?? '')[0]);
            }
            if (str_contains($line, 'RFC:')) {
                $parts = explode('RFC:', $line);
                $accountInfo['rfc'] = trim(explode(',', $parts[1] ?? '')[0]);
            }
            if (str_contains($line, 'Fecha inicio:') && str_contains($line, 'Fecha fin:')) {
                if (preg_match('/Fecha inicio:\s*(\d{2}\/\d{2}\/\d{4}).*Fecha fin:\s*(\d{2}\/\d{2}\/\d{4})/', $line, $matches)) {
                    $accountInfo['period'] = "{$matches[1]} - {$matches[2]}";
                }
            }

            if (!str_contains($line, ',,,,')) {
                $accountInfo['accountName'] = str_replace(',', '', $line);
            }
        }

        return $accountInfo;
    }

    private function parseRow(array $record, ?string $accountNumber): ?Transaction
    {
        if (empty($record['date']) || empty($record['description'])) {
            return null;
        }

        $date = $this->formatDate($record['date']);
        $debit = $this->parseCurrency($record['debit'] ?? '');
        $credit = $this->parseCurrency($record['credit'] ?? '');
        $balance = $this->parseCurrency($record['balance'] ?? '');
        $amount = $credit > 0 ? $credit : -$debit;

        $extractedData = $this->extractFromDescription($record['description']);

        return new Transaction([
            'date' => $date,
            'type' => $credit !== 0 ? 'credit' : 'debit',
            'amount' => $amount,
            'balance' => $balance,
            'reference' => str_replace('_', '', $record['reference'] ?? ''),
            'accountNumber' => $accountNumber,
            'description' => $extractedData['actualDescription'] ?? trim($record['description']),
            'beneficiary' => $extractedData['establishment'] ?? null,
            'rfc' => $extractedData['rfc'] ?? null,
            'trackingKey' => $extractedData['trackingKey'] ?? null,
            'bank' => [
                'id' => '058',
                'code' => '40058',
                'name' => 'BANREGIO',
            ],
            'raw' => $record,
        ]);
    }

    private function extractFromDescription(string $description): array
    {
        $result = [
            'rfc' => null,
            'transactionDate' => null,
            'establishment' => null,
            'actualDescription' => trim($description),
            'rawDescription' => $description
        ];

        try {
            $pattern1 = '/^([A-Z&Ñ]{3,4}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A])\s+(\d{2}\/\d{2}\/\d{4})\s+(.+)$/';
            $pattern2 = '/^([A-Z]{6}\d{3})\s+SPEI\.\s+([^\.]+)\.\s+([\d\s\.]+)\.\s+([^\.]+)\./';
            $pattern3 = '/^\((BE|NB)\)\s+(.+)$/';

            if (preg_match($pattern1, $description, $matches)) {
                $result['rfc'] = trim($matches[1]);
                $result['establishment'] = trim($matches[5]);
                $result['actualDescription'] = $result['establishment'];
            } elseif (preg_match($pattern2, $description, $matches)) {
                $bank = $matches[2];
                $beneficiary = $matches[4];
                $result['establishment'] = trim($beneficiary);
                $result['actualDescription'] = "SPEI {$bank} - {$beneficiary}";

                if (preg_match('/(\b[A-Z0-9]{20,30}\b|\b\d{10,20}\b)/', $description, $trackingMatch)) {
                    $result['trackingKey'] = $trackingMatch[1];
                }
            } elseif (preg_match($pattern3, $description, $matches)) {
                $type = $matches[1];
                $transferDesc = $matches[2];

                if (preg_match('/Transferencia\s+(?:de\s+)?([^\.]+)/i', $transferDesc, $beneficiaryMatch)) {
                    $result['establishment'] = trim($beneficiaryMatch[1]);
                    $result['actualDescription'] = $type === 'BE' ? "Traspaso: {$result['establishment']}" : "Recepción: {$result['establishment']}";
                } else {
                    $result['establishment'] = trim($transferDesc);
                    $result['actualDescription'] = trim($transferDesc);
                }
            } else {
                if (preg_match('/([A-Z&Ñ]{3,4}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])[A-Z0-9]{2}[0-9A])/', $description, $rfcMatch)) {
                    $result['rfc'] = trim($rfcMatch[1]);
                }

                if (str_contains($description, 'SPEI')) {
                    if (preg_match('/SPEI\.\s+[^\.]+\.\s+[\d\s\.]+\.\s+([^\.]+)/', $description, $beneficiaryMatch)) {
                        $result['establishment'] = trim($beneficiaryMatch[1]);
                        $result['actualDescription'] = $result['establishment'];
                    } elseif (preg_match('/\.\s+([^\.\d]+?)(?=\s+\d|$)/', $description, $fallbackMatch)) {
                        $result['establishment'] = trim($fallbackMatch[1]);
                        $result['actualDescription'] = $result['establishment'];
                    }
                } else {
                    $result['establishment'] = trim($description);
                }
            }

        } catch (\Exception $error) {
            return $result;
        }

        return $result;
    }

    private function parseCurrency(string $str): float
    {
        if (empty($str) || trim($str) === '' || $str === '$0.00' || $str === '0.00') {
            return 0.0;
        }

        $cleanStr = str_replace(['$', ','], '', trim($str));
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
