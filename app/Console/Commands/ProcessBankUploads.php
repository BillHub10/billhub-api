<?php

namespace App\Console\Commands;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankAccountUpload;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Support\BankTransaction\Parsers\ParserFactory;
use App\Services\Google\DriveService;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Command\Command as CommandAlias;

class ProcessBankUploads extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-bank-uploads';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Google Drive for recent bank file uploads and process them';

    /**
     * Banks mapping.
     *
     * @var string[]
     */
    protected array $banks = [
        'afirme'     => '062',
        'bajio'      => '030',
        'banorte'    => '072',
        'banregio'   => '058',
        'bbva'       => '012',
        'hsbc'       => '021',
        'santander'  => '014',
        'scotiabank' => '044',
    ];

    /**
     * Execute the console command.
     *
     * @return int
     * @throws Exception
     */
    public function handle(): int
    {
        $drive = app(DriveService::class);

        $items = $drive->getRecentFiles(2);

        if (empty($items)) {
            $this->info('No new files found.');
            return CommandAlias::SUCCESS;
        }

        foreach ($items as $item) {

            $file   = $item['file'];
            $parent = $drive->resolveParentWithMetadata($file);

            $props = $parent?->appProperties ?? [];

            $companyId = $props['company_id'] ?? null;
            $bank      = $props['bank'] ?? null;
            $lowerBank = strtolower($bank) ?? null;
            $bankId    = $this->banks[$lowerBank] ?? null;

            if (! $companyId || ! $bank) {
                $this->warn("File {$file->name} has no company or bank metadata.");
                continue;
            }

            if (BankAccountUpload::where('drive_file_id', $file->id)->exists()) {
                $this->info("File {$file->name} already processed, skipping.");
                continue;
            }

            $content = $drive->client()->files->get($file->id, ['alt' => 'media'])
                ->getBody()->getContents();

            $content = $this->normalizeEncoding($content);

            $md5 = md5($content);

            $uploadedBy = $file->lastModifyingUser->emailAddress
                ?? ($file->owners[0]->emailAddress ?? 'unknown');

            $upload = BankAccountUpload::create([
                'company_id'     => $companyId,
                'drive_file_id'  => $file->id,
                'bank_id'        => $bankId,
                'bank_account_id'=> null,
                'file_name'      => $file->name,
                'status'         => 'pending',
                'message'        => null,
                'uploaded_at'    => Carbon::parse($file->createdTime),
                'md5'            => $md5,
                'uploaded_by'    => $uploadedBy,
            ]);

            $this->info("New file stored: {$file->name} ({$file->id}) for company {$companyId}");

            $this->processBankFile($companyId, $bank, $file, $upload, $content);
        }

        return CommandAlias::SUCCESS;
    }

    /**
     * Process bank file.
     *
     * @param string $companyId
     * @param string $bank
     * @param $file
     * @param BankAccountUpload $upload
     * @param string $content
     * @return void
     * @throws Exception
     */
    /**
     * Process bank file.
     *
     * @throws Exception
     */
    protected function processBankFile(string $companyId, string $bank, $file, BankAccountUpload $upload, string $content): void
    {
        DB::beginTransaction();

        $company = Company::findOrFail($companyId);

        try {
            $this->info("Processing file: {$file->name} for bank: {$bank}");

            /**
             * 1. VALIDATE FILE FORMAT
             */
            $validFormats = [
                'afirme'     => 'csv',
                'banbajio'   => 'csv',
                'banorte'    => 'csv',
                'banregio'   => 'csv',
                'bbva'       => 'txt',
                'hsbc'       => 'xlsx',
                'santander'  => 'csv',
                'scotiabank' => 'txt',
            ];

            $extension = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
            $lowerBank = strtolower($bank);
            $bankId = $this->banks[$lowerBank] ?? null;

            if (!isset($validFormats[$lowerBank]) || $validFormats[$lowerBank] !== $extension) {
                DB::rollBack();

                $msg = __('bank_uploads.invalid_format', [
                    'extension' => $extension,
                    'bank'      => $bank,
                    'allowed'   => $validFormats[$lowerBank] ?? 'unknown'
                ]);

                $upload->update([
                    'status'  => 'failed',
                    'message' => $msg,
                ]);

                $this->error($msg);
                return;
            }

            /**
             * 2. PARSE
             */
            $parser = ParserFactory::forBank($bank);
            $transactions = $parser->parse($content);

            if (empty($transactions)) {
                DB::rollBack();

                $msg = __('bank_uploads.no_transactions');

                $upload->update([
                    'status'  => 'failed',
                    'message' => $msg,
                ]);

                $this->error($msg);
                return;
            }

            $this->info("Found " . count($transactions) . " transactions to process");

            /**
             * 3. IDENTIFY ACCOUNT
             */
            $assignedBankAccount = null;

            if ($lowerBank === 'bbva') {

                $assignedBankAccount = BankAccount::whereHas('client.company', function (Builder $query) use ($companyId) {
                    return $query->where('id', $companyId);
                })->where('bank_id', '012')->first();

                if (! $assignedBankAccount) {
                    DB::rollBack();

                    $msg = __('bank_uploads.bbva_no_account');

                    $upload->update([
                        'status'  => 'failed',
                        'message' => $msg,
                    ]);

                    $this->error($msg);
                    return;
                }

                // BBVA no incluye cuenta → asignar
                foreach ($transactions as $tx) {
                    $tx->accountNumber = $assignedBankAccount->account_number;
                }

            } else {

                $firstTransaction = collect($transactions)->first();

                if ($firstTransaction && $firstTransaction->accountNumber) {
                    $assignedBankAccount = BankAccount::where('account_number', $firstTransaction->accountNumber)
                        ->where('bank_id', $bankId)
                        ->first();
                }
            }

            /**
             * 4. VALIDATE ACCOUNT BELONGS TO COMPANY
             */
            if ($assignedBankAccount && ($assignedBankAccount->client_id !== $company->client_id)) {

                DB::rollBack();

                $msg = __('bank_uploads.account_not_company', [
                    'account' => $assignedBankAccount->account_number
                ]);

                $upload->update([
                    'status'  => 'failed',
                    'message' => $msg,
                ]);

                $this->error($msg);
                return;
            }

            if ($assignedBankAccount) {
                $upload->update(['bank_account_id' => $assignedBankAccount->id]);
            }

            /**
             * 5. PROCESS TRANSACTIONS
             */
            $transactions = collect($transactions)->values();

            $processed = 0;
            $skipped   = 0;

            $skipReasons = [];

            foreach ($transactions as $index => $tx) {

                try {

                    // 🔹 VALIDATION: invalid amount
                    if (! $tx->amount || $tx->amount == 0) {
                        $skipped++;

                        $skipReasons[] = [
                            'index'       => $index,
                            'reason'      => 'invalid_amount',
                            'message'     => __('bank_uploads.skip_reasons.invalid_amount'),
                            'reference'   => $tx->reference,
                            'amount'      => $tx->amount,
                            'date'        => $tx->date,
                            'time'        => $tx->time,
                            'description' => $tx->description,
                            'raw'         => $tx->raw ?? null,
                        ];

                        continue;
                    }

                    $checksum = BankTransaction::generateChecksum($tx->toArray());

                    // 🔹 VALIDATION: duplicate
                    if (BankTransaction::where('checksum', $checksum)->exists()) {
                        $skipped++;

                        $skipReasons[] = [
                            'index'       => $index,
                            'reason'      => 'duplicate_checksum',
                            'message'     => __('bank_uploads.skip_reasons.duplicate_checksum'),
                            'reference'   => $tx->reference,
                            'amount'      => $tx->amount,
                            'date'        => $tx->date,
                            'time'        => $tx->time,
                            'description' => $tx->description,
                            'checksum'    => $checksum,
                        ];

                        continue;
                    }

                    // 🔹 CREATE
                    BankTransaction::create([
                        'bank_id'               => $bankId,
                        'date'                  => $tx->date,
                        'time'                  => $tx->time,
                        'type'                  => $tx->type,
                        'amount'                => $tx->amount,
                        'balance'               => $tx->balance,
                        'description'           => $tx->description,
                        'reference'             => $tx->reference,
                        'account_number'        => $tx->accountNumber,
                        'beneficiary_name'      => $tx->beneficiary,
                        'tracking_key'          => $tx->trackingKey,
                        'raw_data'              => $tx->raw,
                        'checksum'              => $checksum,
                        'transaction_created_at'=> Carbon::parse(trim($tx->date . ' ' . $tx->time)),
                    ]);

                    $processed++;

                } catch (Exception $e) {

                    $skipped++;

                    $skipReasons[] = [
                        'index'   => $index,
                        'reason'  => 'exception',
                        'message' => $e->getMessage(),
                        'reference' => $tx->reference ?? null,
                    ];
                }
            }

            /**
             * 6. BUILD SUMMARY + SAVE TRACE
             */
            $grouped = collect($skipReasons)
                ->groupBy('reason')
                ->map(fn ($items) => $items->count())
                ->toArray();

            // limitar para no explotar DB
            $limitedSkipReasons = collect($skipReasons)
                ->take(500)
                ->values()
                ->toArray();

            $upload->update([
                'status'       => 'processed',
                'message'      => __('bank_uploads.processed_summary', [
                        'processed' => $processed,
                        'skipped'   => $skipped,
                    ]) . ' | ' . __('bank_uploads.skip_summary', [
                        'summary' => json_encode($grouped),
                    ]),
                'skip_meta'    => $limitedSkipReasons,
                'processed_at' => now(),
            ]);

            /**
             * 7. LOG (DEBUG)
             */
            if (!empty($skipReasons)) {
                Log::warning('Bank upload skipped transactions', [
                    'upload_id' => $upload->id,
                    'total'     => count($skipReasons),
                    'sample'    => array_slice($skipReasons, 0, 20),
                ]);
            }

            DB::commit();

            $this->info("Successfully processed file: {$file->name}");

        } catch (Exception $e) {

            DB::rollBack();

            $msg = __('bank_uploads.unknown_exception', [
                'message' => $e->getMessage()
            ]);

            $upload->update([
                'status'  => 'failed',
                'message' => $msg,
            ]);

            $this->error($msg);
        }
    }

    private function normalizeEncoding(string $content): string
    {
        $encoding = mb_detect_encoding(
            $content,
            ['UTF-8', 'Windows-1252', 'ISO-8859-1'],
            true
        );

        if ($encoding && strtoupper($encoding) !== 'UTF-8') {
            return mb_convert_encoding($content, 'UTF-8', $encoding);
        }

        return $content;
    }

}
