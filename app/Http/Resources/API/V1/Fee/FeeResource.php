<?php

namespace App\Http\Resources\API\V1\Fee;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeResource extends JsonResource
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
            'template' => new TemplateResource($this->whenLoaded('template')),
            'type' => $this->type,
            'value' => $this->value,
            'commissioner_account' => new AccountResource($this->whenLoaded('commissionerAccount')),
        ];
    }
}
