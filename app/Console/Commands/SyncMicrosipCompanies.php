<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\MicroSip\Client;
use App\Models\MicroSip\Database;
use App\Models\SAT\Regime;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncMicrosipCompanies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'microsip:sync-companies { --type= : Type of companies to sync: internal or external}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Microsip internal and/or external companies into companies table';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->option('type');

        if ($type && !in_array($type, ['internal', 'external'])) {
            $this->error("Invalid --type value. Allowed values are: internal or external.");
            return 1;
        }

        $this->info('🔄 Starting Microsip to Company sync...');

        if (is_null($type) || $type === 'internal') {
            $this->syncInternalCompanies();
        }

        if (is_null($type) || $type === 'external') {
            $this->syncExternalCompanies();
        }

        $this->info("🎉 Sync complete.");
        return 0;
    }

    /**
     * Sync internal.
     *
     * @return void
     */
    protected function syncInternalCompanies(): void
    {
        $this->line("\n🏢 Syncing internal companies...");

        $usedPaths = Company::internal()->withoutGlobalScopes()->whereNotNull('microsip_db')->pluck('microsip_db')->map('trim')->toArray();

        $databases = Database::query()
            ->whereNotIn('full_path', $usedPaths)
            ->get();

        $total = $databases->count();
        $current = 0;

        foreach ($databases as $database) {
            $current++;
            $this->line("➡️  [{$current}/{$total}] DB: <info>{$database->name}</info>");

            try {
                config()->set('database.connections.microsip.database', $database->full_path);
                DB::purge('microsip');
                DB::reconnect('microsip');

                $record = DB::connection('microsip')->table('DATOS_EMPRESA')->first();

                if (! $record) {
                    $this->warn("⚠️  No DATOS_EMPRESA found.");
                    continue;
                }

                $rfc = trim($record->RFC);

                if (Company::withoutGlobalScopes()->where('rfc', $rfc)->exists()) {
                    $this->line("ℹ️  Skipped existing company: <fg=gray>{$rfc}</> ");
                    continue;
                }

                $company = new Company();
                $company->microsip_db = $database->full_path;
                $company->alias = path_info($database->full_path, PATHINFO_FILENAME);
                $company->name = clean_utf8($record->NOMBRE);
                $company->trade_name = clean_utf8($record->NOMBRE);
                $company->rfc = $rfc;
                $company->contact_emails = '[]';
                $company->type = 'internal';
                $company->entity_type = 'legal_entity';
                $company->status = 'approved';
                $company->is_active = true;
                $company->address_street_name = clean_utf8($record->NOMBRE_CALLE);
                $company->address_ext_num = clean_utf8($record->NUM_EXTERIOR);
                $company->address_int_num = clean_utf8($record->NUM_INTERIOR);
                $company->address_zipcode = clean_utf8($record->CODIGO_POSTAL);
                $company->address_state = clean_utf8($record->ESTADO);
                $company->address_city = clean_utf8($record->CIUDAD);
                $company->address_neighborhood = clean_utf8($record->COLONIA);
                $company->save();

                if (! empty($record->CLAVE_REGIMEN_FISCAL)) {
                    $regime = Regime::find(trim($record->CLAVE_REGIMEN_FISCAL));
                    if ($regime) {
                        $company->regimes()->syncWithoutDetaching([$regime->id]);
                    }
                }

                $this->info("✅ Inserted internal company: <fg=green>{$company->rfc}</>");
            } catch (Throwable $e) {
                $this->warn("❌ Failed to sync DB <fg=red>{$database->name}</>: {$e->getMessage()}");
                continue;
            }
        }
    }

    /**
     * Sync external.
     *
     * @return void
     */
    protected function syncExternalCompanies(): void
    {
        $this->line("\n🌐 Syncing external companies...");

        $microsipCompanies = Company::internal()->where('is_active', true)->whereNotNull('microsip_db')->get();
        $totalDbs = $microsipCompanies->count();
        $currentDbIndex = 0;

        foreach ($microsipCompanies as $internal) {
            $currentDbIndex++;
            $this->line("➡️  [{$currentDbIndex}/{$totalDbs}] Syncing Microsip DB: <info>{$internal->alias}</info>");

            $internal->enableMicrosip();

            $inserted = [];
            $existing = [];

            $createdAfter = ($internal->microsip_last_synced_at ?: now()->subYear()->subDay())->setTimezone('America/Mexico_City')->format('Y-m-d H:i:s');

            foreach (
                Client::with(['address', 'state', 'city', 'seller'])
                    ->where('FECHA_HORA_CREACION', '>=', $createdAfter)
                    ->cursor() as $client
            ) {
                $address = $client->address;

                if (is_null($address) || empty($address->rfc)) {
                    continue;
                }

                $state = $address->state;
                $city = $address->city;

                $company = Company::firstOrCreate(
                    ['rfc' => trim($address->rfc)],
                    [
                        'name' => trim($client->NOMBRE),
                        'trade_name' => trim($client->NOMBRE),
                        'contact_emails' => $address->EMAIL
                            ? collect(explode(';', $address->EMAIL))->map(fn($email) => [
                                'tag' => str_contains($email, 'kabzo') ? 'kabzo' : 'client',
                                'email' => trim($email),
                            ])->toArray()
                            : '[]',
                        'type' => 'external',
                        'entity_type' => $address->TIPO_PERSONA === 'F' ? 'individual' : 'legal_entity',
                        'status' => 'approved',
                        'blacklist' => null,
                        'blacklist_status' => null,
                        'status_reason' => null,
                        'is_active' => $client->ESTATUS === 'A',
                        'address_street_name' => $address->address_street_name,
                        'address_ext_num' => $address->address_ext_num,
                        'address_int_num' => $address->address_int_num,
                        'address_zipcode' => $address->CODIGO_POSTAL,
                        'address_state' => $state?->name,
                        'address_city' => $city?->name,
                        'address_neighborhood' => $address->address_neighborhood,
                        'address_cross_street_1' => null,
                        'address_cross_street_2' => null,
                        'industry_id' => null,
                        'created_by' => null,
                        'deactivate_at' => null,
                    ]
                );

                if ($company->wasRecentlyCreated) {
                    $inserted[] = $company->rfc;
                } else {
                    $existing[] = $company->rfc;
                }

                $regime = Regime::find($address->CLAVE_REGIMEN_FISCAL);
                if ($regime) {
                    $company->regimes()->syncWithoutDetaching([$regime->id]);
                }

                $sellerCode = $client->seller?->code;
                if ($sellerCode) {
                    $user = User::where('internal_id', $sellerCode)->first();
                    if ($user) {
                        $company->promotersExternal()->syncWithoutDetaching([$user->id]);
                        $this->line("  🔗 Linked seller <fg=yellow>{$user->name}</> (code: {$sellerCode}) to company <fg=cyan>{$company->rfc}</>");
                    } else {
                        $this->warn("  ⚠️  Seller code <fg=red>{$sellerCode}</> has no matching user.");
                    }
                } else {
                    $this->line("  ❌ No seller assigned to client <fg=gray>{$client->NOMBRE}</> (<fg=cyan>{$company->rfc}</>)");
                }
            }

            $internal->update(['microsip_last_synced_at' => now()]);

            $this->info("\n✅ Inserted: " . count($inserted));
            foreach ($inserted as $rfc) {
                $this->line("  - <fg=green>{$rfc}</>");
            }

            $this->info("\nℹ️ Existing: " . count($existing));
            foreach ($existing as $rfc) {
                $this->line("  - <fg=gray>{$rfc}</>");
            }

            $this->newLine(2);
        }
    }
}
