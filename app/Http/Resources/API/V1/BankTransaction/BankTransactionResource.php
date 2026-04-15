<?php

namespace App\Http\Resources\API\V1\BankTransaction;

use App\Http\Resources\API\V1\Bank\BankResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankTransactionResource extends JsonResource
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
            'account_number' => $this->account_number,
            'date' => $this->date?->toDateString(),
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'balance' => (float) $this->balance,
            'description' => $this->description,
            'reference' => $this->reference,
            'beneficiary_name' => $this->beneficiary_name,
            'beneficiary_account' => $this->beneficiary_account,
            'tracking_key' => $this->tracking_key,
            'checksum' => $this->checksum,
            'is_return' => $this->is_return,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'bank' => new BankResource($this->whenLoaded('bank')),
        ];
    }
}
