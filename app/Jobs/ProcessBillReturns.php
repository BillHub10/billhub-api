<?php

namespace App\Jobs;

use App\Models\Bill;
use App\Models\BillReturn;
use App\Support\Transaction\TransactionContext;
use App\Support\Transaction\TransactionFactory;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessBillReturns implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Bill id.
     *
     * @var string
     */
    public string $billId;

    /**
     * Returns data array.
     *
     * @var array
     */
    public array $returnsData;

    /**
     * Tracking ID for the transaction context.
     *
     * @var string
     */
    public string $trackingId;

    /**
     * User ID who initiated the process.
     *
     * @var string|null
     */
    public ?string $userId;

    /**
     * Create a new job instance.
     *
     * @param string $billId
     * @param array $returnsData
     * @param string $trackingId
     * @param string|null $userId
     */
    public function __construct(string $billId, array $returnsData, string $trackingId, ?string $userId = null)
    {
        $this->billId = $billId;
        $this->returnsData = $returnsData;
        $this->trackingId = $trackingId;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     *
     * Processes all returns for the specified bill.
     *
     * @return void
     */
    public function handle(): void
    {
        $bill = Bill::find($this->billId);
        if (!$bill) {
            Log::error("Bill not found for returns processing: {$this->billId}");
            return;
        }

        $context = new TransactionContext($this->trackingId);

        foreach ($this->returnsData as $returnData) {
            $this->processSingleReturn($bill, $returnData, $context);
        }
    }

    /**
     * Process a single return.
     *
     * Handles the processing of an individual bill return including:
     * - Validation of return status
     * - Client and account verification
     * - Transaction creation
     * - Status updates
     *
     * @param Bill $bill
     * @param array $returnData
     * @param TransactionContext $context
     * @return void
     */
    protected function processSingleReturn(Bill $bill, array $returnData, TransactionContext $context): void
    {
        DB::transaction(function () use ($bill, $returnData, $context) {

            // Usar 'id' en lugar de 'return_id' ya que viene la estructura completa
            $returnId = $returnData['id'] ?? null;
            if (!$returnId) {
                Log::error("Return ID not found in return data");
                return;
            }

            $billReturn = BillReturn::find($returnId);
            if (!$billReturn) {
                Log::error("BillReturn not found: {$returnId}");
                return;
            }

            if ($billReturn->status !== 'pending' && $billReturn->status !== 'queued') {
                Log::warning("BillReturn already processed: {$billReturn->id}");
                return;
            }

            if (!$bill->client) {
                Log::error("Client not found for return ID: {$billReturn->id}");
                $billReturn->update(['status' => 'failed', 'error' => 'Client not found']);
                return;
            }

            $account = $bill->client->accounts()->first();
            if (!$account) {
                Log::error("No account found for client ID: {$bill->client->id}");
                $billReturn->update(['status' => 'failed', 'error' => 'No account found']);
                return;
            }

            // Prepare transaction data from the return data
            $transactionData = [
                'type' => $returnData['type'],
                'amount' => $returnData['amount'],
                'description' => $returnData['description'],
                'transfer_type' => $returnData['transfer_type'],
                'bank_id' => $returnData['bank_id'],
                'to_external_account_id' => $returnData['to_external_account_id'],
                'to_external_account_name' => $returnData['to_external_account_name'],
                'reference' => $returnData['reference'],
                'is_dispersion' => $returnData['is_dispersion'],
            ];

            // For transfers and withdrawals, use client's account as source
            if (in_array($returnData['type'], ['transfer', 'withdrawal'])) {
                $transactionData['from_account_id'] = $account->id;
            }

            // For deposits, use client's account as destination
            if ($returnData['type'] === 'deposit') {
                $transactionData['to_account_id'] = $account->id;
            }

            try {
                $transaction = TransactionFactory::make($returnData['type'], $transactionData, $context);

                $billReturn->update([
                    'status' => 'completed',
                    'transaction_id' => $transaction->id,
                    'tracking_id' => $context->trackingId,
                    'processed_at' => now(),
                ]);

                Log::info("Return processed successfully: {$billReturn->id}");

            } catch (Exception $e) {
                Log::error("Error processing return {$billReturn->id}: " . $e->getMessage());
                $billReturn->update([
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
