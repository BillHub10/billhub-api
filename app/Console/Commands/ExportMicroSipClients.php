<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\MicroSip\Client;
use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class ExportMicroSipClients extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'microsip:export {databases*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export MicroSIP clients';

    /**
     * CSV headers.
     *
     * @var string[]
     */
    protected $headers = [
        'seller_id',
        'alias',
        'trade_name',
        'email',
        'rfc',
        'curp',
        'type',
        'regime',
        'is_active',
        'start_date',
        'last_updated_date',
        'address_type',
        'address_street_name',
        'address_ext_num',
        'address_int_num',
        'address_zipcode',
        'address_state',
        'address_city',
        'address_neighborhood',
        'address_cross_street_1',
        'address_cross_street_2',
        'opinion_status',
        'industry_id',
    ];

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $companies = Company::internal()->whereIn('microsip_db', $this->argument('databases'))->get();
        foreach ($companies as $company) {

            $this->info("Exporting database $company->microsip_db from $company->name");
            $company->enableMicroSip();

            $filename = "$company->name.csv";
            $handle = fopen(storage_path("app/exports/$filename"), 'w');

            // CSV Headers
            fputcsv($handle, $this->headers, ',', '"', '\\');

            Client::with(['address.state', 'address.city', 'seller'])->where(
                'FECHA_ULT'
            )->cursor();

            foreach ($clients as $client) {
                fputcsv($handle, [
                    $client->seller->NOMBRE ?? '',
                    $client->NOMBRE,
                    $client->NOMBRE,
                    $client->address?->EMAIL ?? '',
                    $client->address?->rfc ?? '',
                    $client->address?->curp ?? '',
                    $client->address?->TIPO_PERSONA === 'M' ? 'legal_entity' : ($client->address?->TIPO_PERSONA === 'F' ? 'individual' : 'U'),
                    $client->address?->CLAVE_REGIMEN_FISCAL ?? '',
                    $client->status === 'A' ? 'true' : 'false',
                    null,
                    null,
                    null,
                    $client->address?->NOMBRE_CALLE ?? '',
                    $client->address?->NUM_EXTERIOR ?? '',
                    $client->address?->NUM_INTERIOR ?? '',
                    $client->address?->CODIGO_POSTAL ?? '',
                    $client->address?->state?->name ?? '',
                    $client->address?->city?->name ?? '',
                    $client->address?->COLONIA ?? '',
                    null,
                    null,
                    null,
                    null
                ]);
            }

            fclose($handle);

            $this->info("CSV file has been saved to: " . storage_path("app/$filename"));
        }
    }
}
