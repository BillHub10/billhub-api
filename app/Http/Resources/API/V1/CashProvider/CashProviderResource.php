<?php

namespace App\Http\Resources\API\V1\CashProvider;

use App\Http\Resources\API\V1\Company\CompanyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashProviderResource extends JsonResource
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
            'name' => $this->name,
            'contact_name' => $this->contact_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'bank_accounts' => $this->bank_accounts,
            'delivery_times' => $this->delivery_times,
            'is_active' => $this->is_active,
            'companies' => CompanyResource::collection($this->whenLoaded('companies')),
        ];
    }
}
