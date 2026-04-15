<?php

namespace App\Http\Resources\API\V1\Account;

use App\Http\Resources\API\V1\Bank\BankResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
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
            'client' => new ClientResource($this->whenLoaded('client')),
            'account_number' => $this->account_number,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'balance' => $this->balance,
            'opened_at' => $this->opened_at,
            'is_active' => $this->is_active,
        ];
    }
}
