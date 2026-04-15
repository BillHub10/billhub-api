<?php

namespace App\Http\Resources\API\V1\Transaction;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Bank\BankResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_account_id' => $this->from_account_id,
            'to_account_id' => $this->to_account_id,
            'to_external_account_id' => $this->to_external_account_id,
            'to_external_account_name' => $this->to_external_account_name,
            'type' => $this->type,
            'transfer_type' => $this->transfer_type,
            'status' => $this->status,
            'amount' => $this->amount,
            'base_amount' => $this->base_amount,
            'commission_base' => $this->commission_base,
            'commission_type' => $this->commission_type,
            'commission_value' => $this->commission_value,
            'from_balance' => $this->from_balance,
            'to_balance' => $this->to_balance,
            'reference' => $this->reference,
            'metadata' => $this->metadata,
            'description' => $this->description,
            'created_at' => $this->created_at,
            'tracking_id' => $this->tracking_id,
            'from' => new AccountResource($this->whenLoaded('from')),
            'to' => new AccountResource($this->whenLoaded('to')),
            'bank' => new BankResource($this->whenLoaded('bank')),
            'cash_provider' => new BankResource($this->whenLoaded('cashProvider')),
            'is_assimilated' => $this->is_assimilated,
            'is_dispersion' => $this->is_dispersion,
            'is_commission' => $this->is_commission,
        ];
    }
}
