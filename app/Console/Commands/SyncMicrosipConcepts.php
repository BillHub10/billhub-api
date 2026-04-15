<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Industry;
use App\Models\MicroSip\Item;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncMicrosipConcepts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'microsip:sync-concepts {--all : Sync all concepts regardless of last sync timestamp}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Microsip Items (concepts) for all internal companies';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $syncAll = $this->option('all');

        $companies = Company::internal()->active()
            ->whereNotNull('microsip_db')
            ->get();

        $totalCompanies = $companies->count();
        $this->info("Found {$totalCompanies} internal companies to sync concepts for.");

        $companyIndex = 0;

        foreach ($companies as $company) {
            $companyIndex++;
            $this->info("➡️  [{$companyIndex}/{$totalCompanies}] Syncing concepts for company: {$company->alias}");

            try {
                $this->syncConceptsForCompany($company, $syncAll);
                $this->info("✅ Synced concepts for company: {$company->alias}");
            } catch (\Throwable $e) {
                $this->error("❌ Failed syncing concepts for {$company->alias}: {$e->getMessage()}");
            }
        }

        $this->info("🎉 All companies processed.");

        return 0;
    }

    /**
     * Sync Microsip Items as concepts for a given company.
     *
     * @param Company $company
     * @param bool $syncAll
     * @return void
     */
    protected function syncConceptsForCompany(Company $company, bool $syncAll = false): void
    {
        config()->set('database.connections.microsip.database', $company->microsip_db);
        DB::purge('microsip');
        DB::reconnect('microsip');

        $company->enableMicrosip();

        $query = Item::with(['line', 'mainKey', 'satKey'])
            ->whereHas('mainKey')
            ->whereHas('satKey')
            ->whereHas('line');

        if (! $syncAll && $company->microsip_last_synced_at) {
            $query->where(
                'FECHA_HORA_CREACION',
                '>=',
                $company->microsip_last_synced_at
                    ->setTimezone('America/Mexico_City')
                    ->format('Y-m-d H:i:s')
            );
        }

        $count = $query->count();
        $this->line("Found {$count} items to sync.");

        $industries = Industry::all()->mapWithKeys(function ($industry) {
            return [strtolower($industry->name) => $industry->id];
        })->toArray();

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $batchSize = 1000;
        $inserted = 0;
        $updated = 0;

        $query->chunk($batchSize, function ($items) use ($company, &$inserted, &$updated, $bar, $industries) {
            foreach ($items as $item) {
                $lineName = strtolower($item->line->NOMBRE ?? '');
                $industryId = $industries[$lineName] ?? null;

                $key = [
                    'microsip_id' => $item->mainKey->CLAVE_ARTICULO_ID,
                    'sat_id'      => $item->satKey->CLAVE,
                    'company_id'  => $company->id,
                ];

                $exists = DB::table('concepts')->where($key)->exists();

                $values = [
                    'industry_id' => $industryId,
                    'description' => $item->NOMBRE,
                    'um'          => $item->UNIDAD_VENTA,
                    'updated_at'  => now(),
                ];

                if (! $exists) {
                    $values['id'] = (string) Str::uuid();
                    $values['created_at'] = now();
                }

                DB::table('concepts')->updateOrInsert($key, $values);

                if ($exists) {
                    $updated++;
                } else {
                    $inserted++;
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->line("\nInserted: {$inserted}");
        $this->line("Updated: {$updated}");
    }
}
