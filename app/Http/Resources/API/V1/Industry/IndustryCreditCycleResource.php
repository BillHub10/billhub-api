<?php

namespace App\Http\Resources\API\V1\Industry;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndustryCreditCycleResource extends JsonResource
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
            'period' => $this->period->format('Y-m'),
            'credit_limit' => $this->credit_limit,
            'credit_used' => $this->credit_used,
            'credit_available' => $this->credit_available,
            'created_at' => $this->created_at,
        ];
    }
}
