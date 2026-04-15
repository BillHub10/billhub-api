<?php

namespace App\Observers;

use App\Models\Opinion;
use App\Models\TaxSituationCertificate;
use App\Models\Company;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TaxSituationCertificateObserver
{
    /**
     * Handle the TaxSituationCertificate "saving" event.
     *
     * @param TaxSituationCertificate $certificate
     * @return void
     * @throws ValidationException
     */
    public function saving(TaxSituationCertificate $certificate): void
    {
        $company = Company::find($certificate->company_id);

        $validator = Validator::make($certificate->toArray(), [
            'company_id' => 'bail|required|exists:companies,id',
            'id_cif' => 'required|string|max:12',
            'reviewed_at' => 'required',
            'rfc' => [
                'required',
                function ($attribute, $value, $fail) use ($company) {
                    if ($value !== $company->rfc) {
                        $fail(__('validation.custom.rfc.mismatch'));
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $company->updateQuietly([
            'address_type' => $certificate->address_type,
            'address_street_name' => $certificate->address_street_name,
            'address_ext_num' => $certificate->address_ext_num,
            'address_int_num' => $certificate->address_int_num,
            'address_zipcode' => $certificate->address_zipcode,
            'address_state' => $certificate->address_state,
            'address_city' => $certificate->address_city,
            'address_neighborhood' => $certificate->address_neighborhood,
            'address_cross_street_1' => $certificate->address_cross_street_1,
            'address_cross_street_2' => $certificate->address_cross_street_2,
        ]);
    }

    /**
     * Handle the TaxSituationCertificate "saved" event.
     *
     * @param TaxSituationCertificate $certificate
     * @return void
     * @throws ValidationException
     */
    public function saved(TaxSituationCertificate $certificate): void
    {
        $document = $certificate->document;
        $documentRequest = $document?->documentRequest;

        if (! $documentRequest) {
            return;
        }

        // Find the 'opinion' document in the same request
        $opinionDocument = $documentRequest->documents()->where('type', 'opinion')->first();

        if (! $opinionDocument) {
            return;
        }

        // Check if there is an Opinion linked to the opinion document
        if (! Opinion::where('document_id', $opinionDocument->id)->exists()) {
            return;
        }

        // If company is approved, mark DocumentRequest as completed
        if ($certificate->company->status === 'approved') {
            $documentRequest->update(['status' => 'completed']);
        }
    }
}
