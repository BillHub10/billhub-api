<?php

namespace App\Http\Resources\API\V1\BankAccountCheckbook;

use App\Http\Resources\API\V1\Bank\BankResource;
use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\BankAccountUpload\BankAccountUploadResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountCheckbookResource extends JsonResource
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
            'bank_account' => new BankAccountResource($this->whenLoaded('bankAccount')),
            'name' => $this->name,
            'check_start' => $this->check_start,
            'check_end' => $this->check_end,
            'total_checks' => $this->total_checks,
            'is_active' => $this->is_active,
            'issued_at' => $this->issued_at,
            'created_at' => $this->created_at,
        ];
    }
}
