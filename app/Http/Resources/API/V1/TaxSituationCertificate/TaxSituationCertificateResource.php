<?php

namespace App\Http\Resources\API\V1\TaxSituationCertificate;

use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaxSituationCertificateResource extends JsonResource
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
            'rfc' => $this->rfc,
            'alias' => $this->alias,
            'name' => $this->name,
            'trade_name' => $this->trade_name,
            'legal_entity_type' => $this->legal_entity_type,
            'start_date' => $this->start_date,
            'last_updated_date' => $this->last_updated_date,
            'reviewed_at' => $this->reviewed_at,
            'address_type' => $this->address_type,
            'address_street_name' => $this->address_street_name,
            'address_ext_num' => $this->address_ext_num,
            'address_int_num' => $this->address_int_num,
            'address_zipcode' => $this->address_zipcode,
            'address_state' => $this->address_state,
            'address_city' => $this->address_city,
            'address_neighborhood' => $this->address_neighborhood,
            'address_cross_street_1' => $this->address_cross_street_1,
            'address_cross_street_2' => $this->address_cross_street_2,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'document' => new DocumentResource($this->whenLoaded('document')),
        ];
    }
}
