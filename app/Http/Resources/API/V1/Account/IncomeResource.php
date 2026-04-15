<?php

namespace App\Http\Resources\API\V1\Account;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncomeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'yesterday' => $this->yesterday,
            'today' => $this->today,
            'month' => $this->month,
            'average' => $this->average,
        ];
    }
}
