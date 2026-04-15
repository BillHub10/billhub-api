<?php

namespace App\Support\SAT\Document\Extractor\Documents;

use Carbon\Carbon;

class Opinion32D extends Extractor
{
    /**
     * Table headers mapping.
     *
     * @var array
     */
    protected array $headers = [
        'cumplimiento de obligaciones' => 'obligations',
        'clave r.f.c.' => 'rfc',
        'folio' => 'folio',
        'nombre, denominación o razón social' => 'name',
        'estimado contribuyente' => 'response',
        'notas' => 'notes',
        'fecha y hora de emisión' => 'reviewed_at'
    ];

    /**
     * Keys mapping.
     *
     * @var string[]
     */
    protected $keys = [
        'folio' => 'folio',
        'nombre, denominación o razón social' => 'name',
        'clave de r.f.c.' => 'rfc',
        'estimado contribuyente' => 'response',
    ];

    /**
     * Available statuses.
     *
     * @var string[]
     */
    protected $statuses = [
        'positiva' => 'positive',
        'positivo' => 'positive',
        'positiva con créditos condonados' => 'positive_with_relief',
        'negativa' => 'negative',
        'negativo' => 'negative',
        'sin obligaciones fiscales' => 'no_tax_obligations',
        'con obligaciones fiscales' => 'with_tax_obligations',
        'no existe opinión' => 'no_opinion',
        'no localizable' => 'not_located',
        'cancelado' => 'canceled',
        'suspendido' => 'suspended',
        'cancelado o suspendido' => 'canceled_or_suspended',
        'no inscritos en el rfc' => 'not_registered',
    ];

    /**
     * Set Folio.
     *
     * @param $value
     * @return string|null
     */
    public function setFolioAttribute($value = null): ?string
    {
        $regex = '/\d{2}[A-Z]{2}\d{7}/iu';
        if (is_null($value) && is_string($value) && preg_match($regex, $value, $matches)) {
            return $matches[0] ?? null;
        }

        if (preg_match($regex, $this->text, $matches)) {
            return $matches[0] ?? null;
        }

        if ($this->extracted['rfc'] && is_array($this->extracted['rfc'])) {
            foreach ($this->extracted['rfc'] as $k => $v) {
                return mb_strtoupper($v);
            }
        }

        return null;
    }

    /**
     * Set RFC.
     *
     * @param $value
     * @return string|null
     */
    public function setRfcAttribute($value = null): ?string
    {
        $regex = '/([A-Z]{3,4}[0-9]{6}[A-Z0-9]{3})/iu';
        if (is_null($value) && is_string($value) && preg_match($regex, $value, $matches)) {
            return $matches[0] ?? null;
        }

        if (preg_match($regex, $this->text, $matches)) {
            return $matches[0] ?? null;
        }

        if ($this->extracted['rfc'] && is_array($this->extracted['rfc'])) {
            foreach ($this->extracted['rfc'] as $k => $v) {
                return mb_strtoupper($k);
            }
        }

        return null;
    }

    /**
     * Set Company Name.
     *
     * @param $value
     * @return string|null
     */
    public function setNameAttribute($value = null): ?string
    {
        if (! empty($value = null) && is_string($value = null)) {
            return $value;
        }

        if (! empty($this->extracted['name']) && is_array($this->extracted['name'])) {
            foreach ($this->extracted['name'] as $k => $v) {
                $name = mb_strtoupper($k);
                return str_replace('_', ' ', $name);
            }
        }

        return $value;
    }

    /**
     * Set status.
     *
     * @param $value
     * @return string
     */
    public function setStatusAttribute($value = null): string
    {
        if (! empty($this->extracted['name']) && is_array($this->extracted['name'])) {
            foreach ($this->extracted['name'] as $k => $v) {
                $status = mb_strtoupper($v);
                return $this->mapOpinionStatus($status);
            }
        }

        $text = $this->getExtracted('response') ?? $this->text;
        $statuses = implode('|', array_map('preg_quote', array_keys($this->statuses)));

        $regex = "/($statuses)/isu";

        if (preg_match($regex, $text, $matches)) {
            $match = trim($matches[0]);
            return $this->mapOpinionStatus($match);
        }

        return 'unknown';
    }

    /**
     * Set Reviewed At.
     *
     * @param $value|null
     * @return Carbon|null
     */
    public function setReviewedAtAttribute(?string $value): ?Carbon
    {
        $text = $this->getExtracted('reviewed_at') ?? $this->text;
        if (preg_match('/\d{1,2}\s+de\s+[A-ZÁÉÍÓÚÑ]+\s+de\s+\d{4},? ?a ?las \d{2}:\d{2} horas/iu', $text, $matches)) {

            $match = trim($matches[0]);
            return empty($match) ? null : parse_spanish_date($match, 'America/Mexico_City');
        }

        return null;
    }

    /**
     * Set obligations.
     *
     * @param $value|null
     * @return Carbon|null
     */
    public function setObligationsAttribute(?string $value): ?array
    {
        return $this->getExtracted('obligations');
    }

    /**
     * Set Due Since.
     *
     * @param $value
     * @return Carbon|null
     */
    public function setDueSinceAttribute($value = null): ?Carbon
    {
        if (! is_array($this->extracted['obligations'] ?? null)) {
            return null;
        }

        $oldest = null;

        foreach ($this->extracted['obligations'] as $obligation) {
            if (empty($obligation['periods'])) {
                continue;
            }

            foreach ($obligation['periods'] as $period) {
                if (!$period instanceof Carbon) {
                    continue;
                }

                if ($oldest === null || $period->lessThan($oldest)) {
                    $oldest = $period;
                }
            }
        }

        return $oldest;
    }

    /**
     * "Before" hook.
     *
     * @return void
     */
    protected function before(): void
    {
        $this->parseVerticalObligations();
    }

    /**
     * Normalize obligations table.
     *
     * @param array $table
     * @return array
     */
    protected function normalizeObligations(array $table): array
    {
        return $this->parseHorizontalObligations($table);
    }

    /**
     * Parse vertical obligations table.
     *
     * @param array $table
     * @return array
     */
    protected function parseHorizontalObligations(array $table): array
    {
        $normalized = [];

        foreach ($table as $row) {
            $key = trim(str_replace("\n", ' ', $row['key'] ?? ''));
            $values = $row['values'] ?? [];

            // Skip if no key or values
            if ($key === '' || empty($values)) {
                continue;
            }

            foreach ($values as $index => $period) {
                $values[$index] = parse_period($period, 'America/Mexico_City');
            }

            $normalized[] = [
                'obligation' => $key,
                'periods' => $values,
            ];
        }

        return $normalized;
    }

    /**
     * Parse vertical obligations table.
     *
     * @return void
     */
    protected function parseVerticalObligations(): void
    {
        $text = $this->text;

        if (! is_string($text)) {
            return;
        }

        $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));

        $obligations = [];
        $currentYear = null;

        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }

            // Detect year line
            if (preg_match('/^Ejercicio\s+(\d{4})$/i', $line, $match)) {
                $currentYear = $match[1];
                continue;
            }

            // Detect period(s) line
            if ($currentYear && preg_match('/^(Enero|Febrero|Marzo|Abril|Mayo|Junio|Julio|Agosto|Septiembre|Octubre|Noviembre|Diciembre|Anual|[1-6](er|do|to)? Bimestre)(.*)$/iu', $line)) {
                $periods = array_map('trim', preg_split('/[\|\/]/', $line)); // "Noviembre | Diciembre"

                foreach ($periods as $period) {
                    $periodWithYear = "$period / $currentYear";

                    $obligations[count($obligations) - 1]['periods'][] = parse_period($periodWithYear, 'America/Mexico_City');
                }

                continue;
            }

            // Detect new obligation
            if (stripos($line, 'Ejercicio') === false && preg_match('/obligaciones que tiene registradas/i', $line) === 0 && preg_match('/(Pago|Entero|Declaración|Presentación)/i', $line)) {
                $currentObligation = $line;

                $obligations[] = [
                    'obligation' => $currentObligation,
                    'periods' => [],
                ];
            }
        }

        if (! empty($obligations)) {
            $this->extracted['obligations'] = $obligations;
        }
    }

    /**
     * Map 32-D opinion status.
     *
     * @param string|null $status
     * @return string|null
     */
    protected function mapOpinionStatus(?string $status = null): ?string
    {
        if (is_null($status)) {
            return null;
        }

        $normalized = mb_strtolower(trim($status));

        return $this->statuses[$normalized] ?? 'unknown';
    }

}
