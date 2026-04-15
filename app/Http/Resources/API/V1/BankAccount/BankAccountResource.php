<?php

namespace App\Http\Resources\API\V1\BankAccount;

use App\Http\Resources\API\V1\Bank\BankResource;
use App\Http\Resources\API\V1\BankAccountCheckbook\BankAccountCheckbookResource;
use App\Http\Resources\API\V1\BankAccountUpload\BankAccountUploadResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Identifiers
            'id' => $this->id,

            // Account data
            'branch' => $this->branch,
            'account_number' => $this->account_number,
            'clabe' => $this->clabe,
            'balance' => $this->balance,
            'currency' => $this->currency,
            'usage' => $this->usage,

            'credit_card_number' => $this->credit_card_number,
            'credit_card_exp_month' => $this->credit_card_exp_month,
            'credit_card_exp_year' => $this->credit_card_exp_year,

            'debit_card_number' => $this->debit_card_number,
            'debit_card_exp_month' => $this->debit_card_exp_month,
            'debit_card_exp_year' => $this->debit_card_exp_year,

            // Status flags
            'status' => $this->status,
            'legal_status' => $this->legal_status,
            'out_of_list_at' => $this->out_of_list_at,
            'canceled_at' => $this->canceled_at,

            'statuses' => $this->whenLoaded(
                'statuses',
                $this->statuses->pluck('status')
            ),

            'is_active' => $this->is_active,
            'is_commission_only' => $this->is_commission_only,
            'is_internal' => $this->is_internal,
            'is_investment' => $this->is_investment,
            'is_return' => $this->is_return,

            // Bank products
            'has_checkbook' => $this->has_checkbook,
            'has_credit_card' => $this->has_credit_card,
            'has_debit_card' => $this->has_debit_card,

            // Business info
            'business_name' => $this->business_name,
            'business_line' => $this->business_line,
            'rfc' => $this->rfc,

            // Contacts
            'representative_name' => $this->representative_name,
            'secondary_representative_name' => $this->secondary_representative_name,
            'signing_user_name' => $this->signing_user_name,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'address' => $this->address,
            'branch_name' => $this->branch_name,

            // Token / credentials (NO password exposure)
            'mail_password' => $this->mail_password,
            'token_expiration_date' => $this->token_expiration_date,
            'token_days' => $this->token_days,
            'token_serial_number' => $this->token_serial_number,
            'token_status' => $this->token_status,

            // Accounting / contract
            'accounting_notes' => $this->accounting_notes,
            'contract_type' => $this->contract_type,

            // Fees
            'monthly_commission' => $this->monthly_commission,
            'spei_commission' => $this->spei_commission,

            // Timestamps
            'uploaded_at' => $this->uploaded_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relations
            'bank' => new BankResource($this->whenLoaded('bank')),
            'client' => new ClientResource($this->whenLoaded('client')),
            'checkbooks' => BankAccountCheckbookResource::collection($this->whenLoaded('checkbooks')),
            'upload' => new BankAccountUploadResource(
                $this->whenLoaded('latestUpload')
            ),
        ];
    }
}
