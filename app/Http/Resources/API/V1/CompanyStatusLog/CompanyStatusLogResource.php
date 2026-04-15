<?php

namespace App\Http\Resources\API\V1\CompanyStatusLog;

use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Http\Resources\API\V1\Opinion\OpinionResource;
use App\Http\Resources\API\V1\TaxSituationCertificate\TaxSituationCertificateResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyStatusLogResource extends JsonResource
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
            'status' => $this->status,
            'blacklist' => $this->blacklist,
            'blacklist_status' => $this->blacklist_status,
            'reason' => __($this->reason, [
                'status' => __("custom.sat.$this->blacklist.statuses.$this->blacklist_status")
            ]),
            'changed_at' => $this->created_at?->toIso8601String(),
            'causer' => $this->when($this->causer, function () {
                return new UserResource($this->causer);
            }),
        ];
    }
}
