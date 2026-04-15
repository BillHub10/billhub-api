<?php

namespace App\Http\Resources\API\V1\Payment;

use App\Http\Resources\API\V1\Bank\BankResource;
use App\Http\Resources\API\V1\Bill\BillResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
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
            'payable_id' => $this->payable_id,
            'payable_type' => $this->payable_type,
            'type' => $this->type,
            'amount' => $this->amount,
            'status' => $this->status,
            'tracking_key' => $this->tracking_key,
            'bank' => new BankResource($this->whenLoaded('bank')),
            'reference' => $this->reference,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'file_type' => $this->file_type,
            'file_size' => $this->file_size,
            'hash_driver' => $this->hash_driver,
            'hash' => $this->hash,
            'url' => $this->url,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'bill' => new BillResource($this->whenLoaded('bill')),
        ];
    }
}
