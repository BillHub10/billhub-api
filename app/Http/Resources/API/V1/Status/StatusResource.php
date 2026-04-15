<?php

namespace App\Http\Resources\API\V1\Status;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatusResource extends JsonResource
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
            'name' => __("statuses.roles.{$this->role()}.{$this->code}"),
            'code' => $this->code,
        ];
    }

    /**
     * Get current role.
     *
     * @return string
     */
    protected function role(): string
    {
        return request()->user()?->getRoleNames()?->first() ?? 'default';
    }
}
