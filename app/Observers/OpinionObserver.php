<?php

namespace App\Observers;

use App\Models\Opinion;
use App\Models\Company;
use App\Models\TaxSituationCertificate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpinionObserver
{
    /**
     * Handle the Opinion "saving" event.
     *
     * @param Opinion $opinion
     * @return void
     * @throws ValidationException
     */
    public function saving(Opinion $opinion): void
    {
        $company = Company::find($opinion->company_id);

        $validator = Validator::make($opinion->toArray(), [
            'company_id' => 'bail|required|exists:companies,id',
            'folio' => 'required|string|max:255',
            'reviewed_at' => 'required|date',
            'status' => [
                'required',
                'string',
                Rule::in(Opinion::$statuses),
            ],
            'due_since' => [
                'required_if:status,negative',
                'nullable',
            ],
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

        $monthsAgo = (int) $opinion->reviewed_at->diffInMonths(Carbon::now());

        if ($opinion->status === 'positive') {
            if ($monthsAgo <= 1) {
                // Automatically approve
                $company->status = 'approved';
                $company->status_reason = Company::$reasons[Company::REASON_32D_POSITIVE_1M];
                $company->deactivate_at = null;
            } elseif ($monthsAgo >= 2 && $monthsAgo <= 6) {
                // Automatically approve with 1-month activation
                $company->status = 'approved';
                $company->status_reason = Company::$reasons[Company::REASON_32D_POSITIVE_6M];
                $company->deactivate_at = Carbon::now()->addMonth();
            } elseif ($monthsAgo >= 7) {
                // Automatically reject
                $company->status = 'rejected';
                $company->status_reason = Company::$reasons[Company::REASON_32D_POSITIVE_7M];
                $company->deactivate_at = null;
            }
        }

        if ($opinion->status === 'negative') {
            if ($monthsAgo <= 6) {

                $dueSince = $opinion->due_since->diffInMonths(Carbon::now());

                if ($dueSince <= 3) {
                    // Automatically approve with 1-month activation
                    $company->status = 'approved';
                    $company->status_reason = Company::$reasons[Company::REASON_32D_NEGATIVE_DUE_3M];
                    $company->deactivate_at = Carbon::now()->addMonth();
                } else if ($dueSince <= 6) {

                    // FLAG AAA

                    // Automatically approve with 1-month activation
                    $company->status = 'pending';
                    $company->status_reason = Company::$reasons[Company::REASON_32D_NEGATIVE_DUE_6M];
                    $company->deactivate_at = Carbon::now()->addMonth();
                } else {

                    $company->status = 'rejected';
                    $company->deactivate_at = null;

                }
            } else {

                $company->status = 'rejected';
                $company->status_reason = Company::$reasons[Company::REASON_32D_NEGATIVE_7M];
                $company->deactivate_at = null;
            }
        }

        $company->opinion_status = $opinion->status;
        $company->saveQuietly();
    }

    /**
     * Handle the Opinion "saving" event.
     *
     * @param Opinion $opinion
     * @return void
     */
    public function saved(Opinion $opinion): void
    {
        $document = $opinion->document;
        $documentRequest = $document?->documentRequest;

        if (! $documentRequest) {
            return;
        }

        // Look for a CSF document in the same document request
        $csfDocument = $documentRequest->documents()->where('type', 'csf')->first();

        if (! $csfDocument) {
            return;
        }

        // Check if there's a TaxSituationCertificate linked to that CSF document
        $tsc = TaxSituationCertificate::where('document_id', $csfDocument->id)->first();

        if (! $tsc) {
            return;
        }

        // Check if company is approved and mark the request as completed
        if ($opinion->company->status === 'approved') {
            $documentRequest->update(['status' => 'completed']);
        }
    }
}
