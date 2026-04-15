<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use Carbon\Carbon;

class DeactivateCompanies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'companies:deactivate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deactivate companies whose deactivate_at has passed';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $now = Carbon::now();

        $companiesToDeactivate = Company::where('is_active', true)
            ->whereNotNull('deactivate_at')
            ->where('deactivate_at', '<=', $now)
            ->get();

        foreach ($companiesToDeactivate as $company) {
            $company->is_active = false;
            $company->save();

            $this->info("Deactivated company ID: {$company->id}");
        }

        $this->info("Done. Total deactivated: " . $companiesToDeactivate->count());
    }
}
