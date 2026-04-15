<?php

namespace App\Http\Resources\API\V1\InternalBillRequest;

use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\CashProvider\CashProviderResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\InternalBill\InternalBillResource;
use App\Http\Resources\API\V1\InternalBillRequestAreaStatus\InternalBillRequestAreaStatusResource;
use App\Http\Resources\API\V1\InternalBillRequestPayment\InternalBillRequestPaymentResource;
use App\Http\Resources\API\V1\Payment\PaymentResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InternalBillRequestResource extends JsonResource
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
            'id'               => $this->id,
            'type'             => $this->type,
            'internal_id'      => $this->internal_id,
            'provider_clabe'   => $this->provider_clabe,
            'amount'           => $this->amount,
            'requested_amount' => $this->requested_amount,
            'hours'            => $this->hours,
            'status'           => $this->status,
            'cancellation_reason' => $this->cancellation_reason,
            'created_at'       => $this->created_at,
            'updated_at'       => $this->updated_at,
            'canceled_by'      => new UserResource($this->whenLoaded('canceledBy')),
            'receiver_company' => new CompanyResource($this->whenLoaded('receiver')),
            'provider'         => new CashProviderResource($this->whenLoaded('provider')),
            'bank_account'     => new BankAccountResource($this->whenLoaded('bankAccount')),
            'area_statuses'    => InternalBillRequestAreaStatusResource::collection($this->whenLoaded('latestAreaStatuses')),
            'payments'         => PaymentResource::collection($this->whenLoaded('payments')),
            'bills'            => InternalBillResource::collection($this->whenLoaded('bills')),
        ];
    }
}
