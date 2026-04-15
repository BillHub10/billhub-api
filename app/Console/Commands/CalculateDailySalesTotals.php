<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\MicroSip\DailySalesTotalService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

class CalculateDailySalesTotals extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'microsip:daily-sales {date? : Date to calculate (Y-m-d). Defaults to yesterday}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate daily sales totals for all internal Microsip companies';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : now()->subDay();

        $this->info("📊 Calculating daily sales totals for {$date->toDateString()}");

        $companies = Company::internal()
            ->whereNotNull('microsip_db')
            ->where('is_active', true)
            ->get();

        $total = $companies->count();
        $current = 0;

        foreach ($companies as $company) {
            $current++;

            $this->line("➡️  [{$current}/{$total}] {$company->alias}");

            try {
                app(DailySalesTotalService::class)
                    ->calculateForCompany($company, $date);

                $this->info("  ✅ Completed for {$company->alias}");
            } catch (Throwable $e) {
                $this->warn("  ❌ Failed for {$company->alias}: {$e->getMessage()}");
            }
        }

        $this->info("🎉 Daily sales totals calculation finished.");

        return self::SUCCESS;
    }
}
