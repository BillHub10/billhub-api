<?php

namespace App\Http\Resources\API\V1\Industry;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndustryCreditTransactionResource extends JsonResource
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
            'amount' => $this->amount,
            'description' => $this->description,
            'billable_type' => class_basename($this->billable_type),
            'billable_id' => $this->billable_id,
            'period' => $this->cycle->period->format('Y-m'),
            'created_at' => $this->created_at,
        ];
    }
}
