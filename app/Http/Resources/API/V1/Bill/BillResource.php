<?php

namespace App\Http\Resources\API\V1\Bill;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\BillAreaStatus\BillAreaStatusResource;
use App\Http\Resources\API\V1\BillReturn\BillReturnResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Http\Resources\API\V1\Payment\PaymentResource;
use App\Http\Resources\API\V1\SAT\RegimeResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillResource extends JsonResource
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
            'internal_id' => $this->internal_id,
            'type' => $this->type,
            'cfdi_usage' => $this->cfdi_usage,
            'payment_type' => $this->payment_type,
            'payment_method' => $this->payment_method,
            'invoice_status' => $this->invoice_status,
            'notes' => $this->notes,
            'total' => $this->total,
            'commission_type' => $this->commission_type,
            'commission_value' => $this->commission_value,
            'commission_base' => $this->commission_base,
            'commission_total' => $this->commission_total,
            'relevance' => $this->relevance,
            'commissions' => $this->commissions,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'seller' => new UserResource($this->whenLoaded('seller')),
            'commission_seller' => new UserResource($this->whenLoaded('commissionSeller')),
            'account' => new AccountResource($this->whenLoaded('account')),
            'client' => new ClientResource($this->whenLoaded('client')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'industry' => new IndustryResource($this->whenLoaded('industry')),
            'template' => new TemplateResource($this->whenLoaded('template')),
            'causer' => new UserResource($this->whenLoaded('causer')),
            'help_desk' => new HelpDeskResource($this->whenLoaded('helpDesk')),
            'regime' => new RegimeResource($this->whenLoaded('regime')),
            'concepts' => ConceptResource::collection($this->whenLoaded('concepts')),
            'area_statuses' => BillAreaStatusResource::collection($this->whenLoaded('latestAreaStatuses')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'returns' => BillReturnResource::collection($this->whenLoaded('returns')),
            'returns_count' => $this->whenCounted('returns')
        ];
    }
}
