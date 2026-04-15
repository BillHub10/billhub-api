<?php

namespace App\Http\Resources\API\V1\InternalBillRequestItem;

use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\InternalBillRequest\InternalBillRequestResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InternalBillRequestItemResource extends JsonResource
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
            'id'            => $this->id,
            'company_id'    => $this->company_id,
            'amount'        => $this->amount,
            'status'        => $this->status,
            'created_at'    => $this->created_at?->toISOString(),
            'updated_at'    => $this->updated_at?->toISOString(),
            'company'       => new CompanyResource($this->whenLoaded('company')),
            'assigned_user' => new UserResource($this->whenLoaded('assignedUser')),
            'request'       => new InternalBillRequestResource($this->whenLoaded('request')),
        ];
    }
}
