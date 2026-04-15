<?php

namespace App\Http\Resources\API\V1\BillReturn;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillReturnResource extends JsonResource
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
            'type' => $this->type,
            'status' => $this->status,
            'currency' => $this->currency,
            'amount' => $this->amount,
            'bank_name' => $this->bank_name,
            'to_external_account_id' => $this->to_external_account_id,
            'to_external_account_name' => $this->to_external_account_name,
            'transfer_type' => $this->transfer_type,
            'description' => $this->description,
            'reference' => $this->reference,
            'tracking_id' => $this->tracking_id,
            'recipient' => $this->recipient,
            'delivery_type' => $this->delivery_type,
            'delivery_address' => $this->delivery_address,
            'delivery_schedule' => $this->delivery_schedule,
            'delivery_denomination' => $this->delivery_denomination,
            'created_at' => $this->created_at,
        ];
    }
}
