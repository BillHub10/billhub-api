<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use App\Models\InternalBill;
use App\Models\MicroSip\Bill as MicroSipBill;

class SyncInternalBillsStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'internal-bills:sync-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync pending InternalBills with their Micro SIP status and handle missing receivers.';

    /**
     * Handler.
     *
     * @return int
     */
    public function handle(): int
    {
        $mapping = [
            'C' => 'cancelled',
            'D' => 'returned',
            'N' => 'completed',
        ];

        $internalBillsByIssuer = InternalBill::where('billing_status', 'pending')
            ->with('issuer', 'receiver')
            ->get()
            ->groupBy('issuer_company_id');

        foreach ($internalBillsByIssuer as $issuerId => $bills) {
            $issuer = $bills->first()->issuer;

            if (! $issuer) {
                $this->warn("Issuer not found for group with ID {$issuerId}");
                continue;
            }

            $this->info('Enabling Micro SIP for ' . $issuer->name . '...');

            $issuer->enableMicroSip();

            foreach ($bills as $internalBill) {
                $microBill = MicroSipBill::query()
                    ->with('client.address')
                    ->whereHas('customFields', function ($query) use ($internalBill) {
                        $query->where('INTERNAL_ID', $internalBill->internal_id);
                    })
                    ->first();

                if (! $microBill) {
                    $this->info("No Micro SIP bill found for InternalBill {$internalBill->internal_id}");
                    continue;
                }

                if (! $internalBill->receiver) {
                    $this->warn("InternalBill {$internalBill->internal_id} has no receiver. Attempting auto-assign...");
                    $this->handleMissingReceiver($internalBill, $microBill);
                }

                $estatusFirebird = $microBill->ESTATUS;
                $newStatus = $mapping[$estatusFirebird] ?? null;

                if ($newStatus && $internalBill->billing_status !== $newStatus) {
                    $internalBill->billing_status = $newStatus;
                    $internalBill->microsip_id = $microBill->DOCTO_VE_ID;
                    $internalBill->folio = $microBill->FOLIO;
                    $internalBill->save();
                    $this->info("InternalBill {$internalBill->internal_id} updated to {$internalBill->billing_status}");
                }
            }
        }

        return self::SUCCESS;
    }

    /**
     * Placeholder method for handling missing receiver.
     *
     * @param InternalBill $internalBill
     * @param MicroSipBill $microBill
     */
    protected function handleMissingReceiver(InternalBill $internalBill, MicroSipBill $microBill): void
    {
        $rfc = $microBill->client?->address?->rfc;

        if (! $rfc) {
            $this->warn("Cannot auto-assign receiver to InternalBill {$internalBill->internal_id}: Micro SIP RFC not found.");
            return;
        }

        // Buscar una company interna por RFC
        $company = Company::internal()
            ->where('rfc', $rfc)
            ->first();

        if (! $company) {
            $this->warn("No internal Company found with RFC {$rfc} for InternalBill {$internalBill->internal_id}");
            return;
        }

        // Asignar receiver
        $internalBill->receiver_company_id = $company->id;
        $internalBill->save();

        $this->info("Assigned receiver {$company->name} ({$rfc}) to InternalBill {$internalBill->internal_id}");
    }
}
