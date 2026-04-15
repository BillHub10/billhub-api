<?php

namespace App\Http\Resources\API\V1\Company;

use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Http\Resources\API\V1\Opinion\OpinionResource;
use App\Http\Resources\API\V1\TaxSituationCertificate\TaxSituationCertificateResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicDocumentResource extends JsonResource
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
            'trade_name' => $this->trade_name,
        ];
    }
}
