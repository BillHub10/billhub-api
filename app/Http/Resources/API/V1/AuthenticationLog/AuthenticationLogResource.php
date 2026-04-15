<?php

namespace App\Http\Resources\API\V1\AuthenticationLog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthenticationLogResource extends JsonResource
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
            'ip' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'login_at' => $this->login_at,
            'logout_at' => $this->logout_at,
        ];
    }
}
