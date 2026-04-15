<?php

namespace App\Http\Resources\API\V1\DailySalesTotal;

use App\Http\Resources\API\V1\Company\CompanyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DailySalesTotalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date,
            'totals' => [
                'immediate_payment' => $this->immediate_payment_total,
                'credit_payment' => $this->credit_payment_total,
                'complements' => $this->complements_total,
            ],
            'company' => new CompanyResource($this->whenLoaded('company')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
