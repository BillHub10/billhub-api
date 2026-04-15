<?php

namespace App\Support\SAT\Document\Extractor\Documents;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Csf extends Extractor
{
    /**
     * Table headers mapping.
     *
     * @var array
     */
    protected array $headers = [
        'cédula de identificación fiscal' => 'certificate_metadata',
        'datos de identificación del contribuyente' => 'contributor_identification',
        'datos del domicilio registrado' => 'registered_address',
        'datos de ubicación' => 'registered_address',
        'actividades económicas' => 'economic_activities',
        'obligaciones' => 'obligations',
        'regímenes' => 'regimes'
    ];

    /**
     * Keys mapping.
     *
     * @var string[]
     */
    protected $keys = [
        'curp' => 'curp',
        'rfc' => 'rfc',
        'denominación/razón social' => 'name',
        'nombre (s)' => 'names',
        'primer apellido' => 'lastname',
        'segundo apellido' => 'maternal_lastname',
        'régimen capital' => 'legal_entity_type',
        'nombre comercial' => 'trade_name',
        'fecha inicio de operaciones' => 'start_date',
        'estatus en el padrón' => 'status',
        'fecha de último cambio de estado' => 'last_updated_date',
        'correo electrónico' => 'email',
        'tel. fijo lada' => 'lada',
        'número' => 'phone',
        'código postal' => 'address_zipcode',
        'tipo de vialidad' => 'address_street_type',
        'nombre de vialidad' => 'address_street_name',
        'número exterior' => 'address_ext_num',
        'número interior' => 'address_int_num',
        'nombre de la colonia' => 'address_neighborhood',
        'nombre de la localidad' => 'address_locality',
        'nombre del municipio o demarcación territorial' => 'address_city',
        'nombre de la entidad federativa' => 'address_state',
        'entre calle' => 'address_cross_street_1',
        'y calle' => 'address_cross_street_2',
    ];

    /**
     * Regimes.
     *
     * @var array|array[]
     */
    protected array $regimes = [
        'régimen general de ley personas morales' => 601,
        'personas morales con fines no lucrativos' => 603,
        'sueldos y salarios e ingresos asimilados a salarios' => 605,
        'arrendamiento' => 606,
        'régimen de enajenación o adquisición de bienes' => 607,
        'demás ingresos' => 608,
        'consolidación' => 609,
        'residentes en el extranjero sin establecimiento permanente en méxico' => 610,
        'ingresos por dividendos (socios y accionistas)' => 611,
        'personas físicas con actividades empresariales y profesionales' => 612,
        'ingresos por intereses' => 614,
        'régimen de los ingresos por obtención de premios' => 615,
        'sin obligaciones fiscales' => 616,
        'sociedades cooperativas de producción que optan por diferir sus ingresos' => 620,
        'incorporación fiscal' => 621,
        'actividades agrícolas, ganaderas, silvícolas y pesqueras' => 622,
        'opcional para grupos de sociedades' => 623,
        'régimen de los coordinados' => 624,
        'régimen de las actividades empresariales con ingresos a través de plataformas tecnológicas' => 625,
        'régimen simplificado de confianza' => 626,
        'hidrocarburos' => 628,
    ];


    /**
     * Set CIF ID.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setIdCifAttribute(?string $value): ?string
    {
        $extracted = $this->getExtracted('certificate_metadata');
        $text = $this->text;

        $from = empty($extracted) ? $text : $extracted;

        if (preg_match('/idCIF:\s*(\d{5,})/i', $from, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Set reviewed at.
     *
     * @param string|null $value
     * @return Carbon|null
     */
    public function setReviewedAtAttribute(?string $value): ?Carbon
    {
        if (preg_match('/\d{1,2}\s+DE\s+[A-ZÁÉÍÓÚÑ]+\s+DE\s+\d{4}/iu', $this->text, $matches)) {

            $match = trim($matches[0]);
            return empty($match) ? null : parse_spanish_date($match);
        }

        return null;
    }

    /**
     * Set CURP.
     *
     * @param $value
     * @return string|null
     */
    public function setCurpAttribute($value): ?string
    {
        return $value;
    }

    /**
     * Set RFC.
     *
     * @param $value
     * @return string|null
     */
    public function setRfcAttribute($value): ?string
    {
        return $value;
    }

    /**
     * Set name.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setNameAttribute(?string $value): ?string
    {
        if (! is_null(Arr::get($this->extracted, 'contributor_identification.curp'))) {
            return implode(' ',
                array_filter([
                    Arr::get($this->extracted, 'contributor_identification.names'),
                    Arr::get($this->extracted, 'contributor_identification.lastname'),
                    Arr::get($this->extracted, 'contributor_identification.maternal_lastname'),
                ])
            );
        }

        return $value;
    }

    /**
     * Set full name.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setNamesAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set lastname.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setLastnameAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set maternal lastname.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setMaternalLastnameAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set legal entity type.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setLegalEntityTypeAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set trade name.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setTradeNameAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set start date.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setStartDateAttribute(?string $value): ?Carbon
    {
        return is_null($value) ? $value : parse_spanish_date($value, 'America/Mexico_City');
    }

    /**
     * Set status.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setStatusAttribute(?string $value): ?string
    {
        return $this->mapStatus($value);
    }

    /**
     * Set last updated date.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setLastUpdatedDateAttribute(?string $value): ?Carbon
    {
        return is_null($value) ? $value : parse_spanish_date($value, 'America/Mexico_City');
    }

    /**
     * Set email.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setEmailAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set lada.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setLadaAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set phone.
     *
     * @param $value
     * @return string|null
     */
    public function setPhoneAttribute($value): ?string
    {
        return $value;
    }

    /**
     * Set zipcode.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressZipcodeAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set street type.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressStreetTypeAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set street name.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressStreetNameAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set exterior number.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressExtNumAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set interior number.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressIntNumAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set neighborhood.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressNeighborhoodAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set locality.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressLocalityAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set city.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressCityAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set state.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressStateAttribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set first cross street.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressCrossStreet1Attribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set second cross street.
     *
     * @param string|null $value
     * @return string|null
     */
    public function setAddressCrossStreet2Attribute(?string $value): ?string
    {
        return $value;
    }

    /**
     * Set regimes.
     *
     * @param $value|null
     * @return Carbon|null
     */
    public function setEconomicActivitiesAttribute(?array $value): ?array
    {
        return $this->getExtracted('economic_activities');
    }

    /**
     * Set regimes.
     *
     * @param $value|null
     * @return Carbon|null
     */
    public function setRegimesAttribute(?array $value): ?array
    {
        return $this->getExtracted('regimes');
    }

    /**
     * Set regimes.
     *
     * @param $value|null
     * @return Carbon|null
     */
    public function setObligationsAttribute(?array $value): ?array
    {
        return $this->getExtracted('obligations');
    }

    /**
     * Normalize economic activities.
     *
     * @param array $table
     * @return array
     */
    public function normalizeEconomicActivities(array $table): array
    {
        $normalized = [];

        foreach ($table as $index => $row) {
            if ($index === 0) {
                continue;
            }

            if (! empty($row['values'])) {
                [$activity, $percentage, $startDate] = $row['values'];

                // Normalize date if format is d/m/Y
                if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $startDate)) {
                    $startDate = Carbon::createFromFormat('d/m/Y', $startDate);
                }

                $normalized[] = [
                    'activity' => $activity,
                    'percentage' => $percentage,
                    'start_date' => $startDate,
                ];
            }
        }

        return $normalized;
    }

    /**
     * Normalize regimes.
     *
     * @param array $table
     * @return array
     */
    protected array $fixedRegimes = [
        'régimen general de ley personas morales' => 601,
        'personas morales con fines no lucrativos' => 603,
        'sueldos y salarios e ingresos asimilados a salarios' => 605,
        'arrendamiento' => 606,
        'régimen de enajenación o adquisición de bienes' => 607,
        'demás ingresos' => 608,
        'consolidación' => 609,
        'residentes en el extranjero sin establecimiento permanente en méxico' => 610,
        'ingresos por dividendos (socios y accionistas)' => 611,
        'personas físicas con actividades empresariales y profesionales' => 612,
        'ingresos por intereses' => 614,
        'régimen de los ingresos por obtención de premios' => 615,
        'sin obligaciones fiscales' => 616,
        'sociedades cooperativas de producción que optan por diferir sus ingresos' => 620,
        'incorporación fiscal' => 621,
        'actividades agrícolas, ganaderas, silvícolas y pesqueras' => 622,
        'opcional para grupos de sociedades' => 623,
        'coordinados' => 624,
        'régimen de las actividades empresariales con ingresos a través de plataformas tecnológicas' => 625,
        'régimen simplificado de confianza' => 626,
        'hidrocarburos' => 628,
    ];

    /**
     * Normalize regimes.
     *
     * @param array $table
     * @return array
     */
    public function normalizeRegimes(array $table): array
    {
        $normalized = [];

        foreach ($table as $key => $value) {
            // Skip header
            if ($key === 'régimen') {
                continue;
            }

            // Capitalize first letter for output regime string
            $regime = collect(explode('.', $key))
                ->map(function ($part) {
                    $part = Str::of($part)
                        ->replace('_', ' ')
                        ->trim()
                        ->toString();

                    return ucfirst($part);
                })
                ->implode('.');

            // Normalize date if format is d/m/Y
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
                $startDate = Carbon::createFromFormat('d/m/Y', $value, 'America/Mexico_City');
            } else {
                $startDate = $value;
            }

            $lookup = Str::lower($regime);

            $result = fuzzy_match($lookup, $this->regimes);

            // Get the regime ID or null if not found
            $id = $this->regimes[$result] ?? null;

            $normalized[] = [
                'id' => $id,
                'regime' => $regime,
                'start_date' => $startDate,
            ];
        }

        return $normalized;
    }

    /**
     * Normalize obligations.
     *
     * @param array $table
     * @return array
     */
    public function normalizeObligations(array $table): array
    {
        $normalized = [];

        foreach ($table as $index => $row) {
            if ($index === 0) {
                continue; // skip header
            }

            $description = trim(preg_replace('/\s+/', ' ', $row['key']));
            $due = isset($row['values'][0]) ? trim(preg_replace('/\s+/', ' ', $row['values'][0])) : null;
            $startDate = $row['values'][1] ?? null;

            // Normalize date if format is d/m/Y
            if ($startDate && preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $startDate)) {
                $startDate = Carbon::createFromFormat('d/m/Y', $startDate, 'America/Mexico_City');
            }

            $normalized[] = [
                'description' => $description,
                'due' => $due,
                'start_date' => $startDate,
            ];
        }

        return $normalized;
    }

    /**
     * Map status.
     *
     * @param string|null $status
     * @return string|null
     */
    protected function mapStatus(?string $status = null): ?string
    {
        if (is_null($status)) {
            return null;
        }

        $map = [
            'ACTIVO' => 'active',
            'ACTIVO – NO LOCALIZADO' => 'active_not_located',
            'ACTIVO - NO LOCALIZADO' => 'active_not_located',
            'ACTIVO – UBICACIÓN NO VÁLIDA' => 'active_invalid_location',
            'ACTIVO - UBICACIÓN NO VÁLIDA' => 'active_invalid_location',
            'SUSPENSIÓN DE ACTIVIDADES' => 'activity_suspended',
            'CANCELADO' => 'canceled',
            'CANCELADO POR DEFUNCIÓN' => 'canceled_due_to_death',
            'NO LOCALIZADO' => 'not_located',
            'PRESUNTO NO LOCALIZADO' => 'presumed_not_located',
            'SIN OBLIGACIONES FISCALES' => 'no_tax_obligations',
            'CON OBLIGACIONES FISCALES' => 'with_tax_obligations',
        ];

        $normalized = mb_strtoupper(trim($status));

        return $map[$normalized] ?? null;
    }
}
