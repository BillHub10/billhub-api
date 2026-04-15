<?php

namespace App\Http\Resources\API\V1\InternalBill;

use App\Http\Resources\API\V1\BillAreaStatus\BillAreaStatusResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Payment\PaymentResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InternalBillResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'internal_id' => $this->internal_id,
            'microsip_id' => $this->microsip_id,
            'folio' => $this->folio,
            'tracking_id' => $this->tracking_id,
            'assigned_user' => new UserResource($this->whenLoaded('assignedUser')),
            'amount' => $this->amount,
            'paid_amount' => $this->paid_amount,
            'type' => $this->type,
            'status' => $this->status,
            'billing_status' => $this->billing_status,
            'cancellation_reason' => $this->cancellation_reason_text,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'issuer_company' => new CompanyResource($this->whenLoaded('issuer')),
            'receiver_company' => new CompanyResource($this->whenLoaded('receiver')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'area_statuses' => BillAreaStatusResource::collection($this->whenLoaded('latestAreaStatuses')),
        ];
    }
}
