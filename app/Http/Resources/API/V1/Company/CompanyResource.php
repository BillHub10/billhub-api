<?php

namespace App\Http\Resources\API\V1\Company;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\DocumentRequest\DocumentRequestResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Http\Resources\API\V1\Opinion\OpinionResource;
use App\Http\Resources\API\V1\SAT\RegimeResource;
use App\Http\Resources\API\V1\TaxSituationCertificate\TaxSituationCertificateResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Account;
use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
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
            'email' => $this->email,
            'contact_emails' => $this->contact_emails,
            'entity_type' => $this->entity_type,
            'type' => $this->type,
            'start_date' => $this->start_date,
            'last_updated_date' => $this->last_updated_date,
            'is_active' => $this->is_active,
            'is_disposable' => $this->is_disposable,
            'is_return' => $this->is_return,
            'is_repse' => $this->is_repse,
            'usage' => $this->usage,
            'status' => $this->status,
            'blacklist' => $this->blacklist,
            'blacklist_status' => $this->blacklist_status,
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
            'deactivate_at' => $this->deactivate_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'regimes' => RegimeResource::collection($this->whenLoaded('regimes')),
            'opinion' => new OpinionResource($this->whenLoaded('latestOpinion')),
            'tax_situation_certificate' => new TaxSituationCertificateResource($this->whenLoaded('latestTaxSituationCertificate')),
            'client' => new ClientResource($this->whenLoaded('client')),
            'direct_documents' => DocumentResource::collection($this->whenLoaded('directDocuments',)),
            'documents' => DocumentResource::collection($this->whenLoaded('documents')),
            'industry' => new IndustryResource($this->whenLoaded('industry')),
            'promoters_external' => UserResource::collection($this->whenLoaded('promotersExternal')),
            'promoters_internal' => UserResource::collection($this->whenLoaded('promotersInternal')),
            'document_request' => new DocumentRequestResource($this->whenLoaded('documentRequest')),
            'accounts' => AccountResource::collection($this->whenLoaded('accounts')),
            'bank_accounts' => BankAccountResource::collection($this->whenLoaded('bankAccounts')),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'bank_balances' => $this->whenLoaded('bankAccounts', function () {
                return [
                    'total' => $this->bankAccounts->sum('balance'),
                    'accounts' => $this->bankAccounts->map(fn (BankAccount $account) => [
                        'id' => $account->id,
                        'name' => $account->name,
                        'balance' => $account->balance,
                    ]),
                ];
            }),
            'balances' => $this->whenLoaded('accounts', function () {
                return [
                    'total' => $this->accounts->sum('balance'),
                    'accounts' => $this->accounts->map(fn (Account $account) => [
                        'id' => $account->id,
                        'name' => $account->name,
                        'balance' => $account->balance,
                    ]),
                ];
            }),
            $this->mergeWhen(isset($this->income), [
                'income' => $this->income,
            ]),
            'internal_bill_requests_total' => $this->whenLoaded(
                'internalBillRequestItems',
                fn () => $this->internalBillRequestItems
                    ->where('status', 'pending')
                    ->sum('amount')
            ),
            'bank_account_holds_total' => $this->whenLoaded(
                'bankAccounts',
                fn () => $this->bankAccounts
                    ->loadMissing('holds')
                    ->flatMap->holds
                    ->sum('amount')
            ),
            'total_locked_funds' => $this->whenLoaded(
                'bankAccounts',
                function () {
                    $retentions = $this->internalBillRequestItems
                        ? $this->internalBillRequestItems->where('status', 'pending')->sum('amount')
                        : 0;

                    $holds = $this->bankAccounts
                        ? $this->bankAccounts->loadMissing('holds')->flatMap->holds->sum('amount')
                        : 0;

                    return $retentions + $holds;
                }
            ),
        ];
    }
}
