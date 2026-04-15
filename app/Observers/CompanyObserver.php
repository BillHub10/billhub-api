<?php

namespace App\Observers;

use App\Models\Client;
use App\Models\Company;
use App\Models\CompanyStatusLog;
use App\Services\Company\CompanyDriveProvisioner;
use Google\Service\Exception;

class CompanyObserver
{
    /**
     * Handle the Company "creating" event.
     *
     * @param Company $company
     * @return void
     */
    public function creating(Company $company): void
    {
        $company->email = generate_email($company->id);
        $company->created_by = request()->user()?->id;
        $company->status_reason = Company::$reasons[Company::REASON_CREATED];

        if (is_null($company->client_id)) {
            $client = Client::firstWhere('email', $company->email);

            if (is_null($client)) {

                $client = Client::create([
                    'type' => $company->type === 'external' ? 'regular' : 'internal',
                    'name' => $company->name,
                    'lastname' => null,
                    'email' => $company->email,
                    'mobile' => $company->mobile,
                    'is_active' => $company->is_active,
                ]);

            }

            // Associate the created company to the client
            $company->client_id = $client->id;
        }

        $company->status = $company->type === 'internal' ? 'approved' : 'pending';
    }

    /**
     * Handle the Company "created" event.
     *
     * @param Company $company
     * @return void
     * @throws Exception
     */
    public function created(Company $company): void
    {
        $company->documentRequests()->create([
            'description' => 'created',
        ]);

        $company->updateBlacklistInfo();
        app(CompanyDriveProvisioner::class)->provision($company);
    }

    /**
     * Handle the Company "updating" event.
     *
     * @param Company $company
     * @return void
     */
    public function updating(Company $company): void
    {
        // Check if 'is_active' field is being changed
        if ($company->isDirty('is_active')) {
            // Update the related client's is_active field
            $company->load('client');
            $company->client?->updateQuietly([
                'is_active' => $company->is_active,
            ]);
        }

        if ($company->isDirty('status')) {

            $reason = $company->isDirty('status_reason') ?
                $company->status_reason :
                Company::$reasons[Company::REASON_APPROVED];

            if ($company->status === 'approved') {
                $company->status_reason = $reason;
                $company->documentRequests()->update([
                    'status' => 'completed',
                ]);
            }

        }
    }

    /**
     * Handle the Company "updated" event.
     *
     * @param Company $company
     * @return void
     * @throws Exception
     */
    public function updated(Company $company): void
    {
        if ($company->wasChanged('is_active') && $company->is_active === true) {
            app(CompanyDriveProvisioner::class)->provision($company);
        }
    }

    /**
     * Handle the Company "saved" event.
     *
     * @param Company $company
     * @return void
     */
    public function saved(Company $company): void
    {
        if (
            $company->wasRecentlyCreated ||
            $company->wasChanged('status') ||
            $company->wasChanged('blacklist') ||
            $company->wasChanged('blacklist_status')
        ) {
            $log = CompanyStatusLog::create([
                'company_id'       => $company->id,
                'status'           => $company->status,
                'blacklist'        => $company->blacklist,
                'blacklist_status' => $company->blacklist_status,
                'reason'           => $company->status_reason,
                'causer_id'        => optional(request()->user())->getKey(),
                'causer_type'      => optional(request()->user())->getMorphClass(),
            ]);

            if ($company->wasChanged('status')) {
                $company->notifyStatusChange($log);
            }
        }
    }
}
