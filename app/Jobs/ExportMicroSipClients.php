<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\MicroSip\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExportMicroSipClients implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 1;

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
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $companies = Company::internal()->whereNotNull('microsip_db')->get();
        foreach ($companies as $company) {
            $company->enableMicroSip();

            $filename = "$company->name.csv";
            $handle = fopen(storage_path("app/exports/$filename"), 'w');

            // CSV Headers
            fputcsv($handle, $this->headers, ',', '"', '\\');

            foreach (Client::newest()->with(['address.state', 'address.city', 'seller'])->cursor() as $client) {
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
        }
    }
}
