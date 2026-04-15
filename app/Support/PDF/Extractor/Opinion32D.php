<?php

namespace App\Support\PDF\Extractor;

use Carbon\Carbon;
use RuntimeException;
use Symfony\Component\Process\Process;

class Opinion32D extends Base
{
    /**
     * Process.
     *
     * @var Process
     */
    protected Process $process;

    /**
     * Months list.
     *
     * @var array|int[]
     */
    protected array $months = [
        'enero' => 1,
        'febrero' => 2,
        'marzo' => 3,
        'abril' => 4,
        'mayo' => 5,
        'junio' => 6,
        'julio' => 7,
        'agosto' => 8,
        'septiembre' => 9,
        'octubre' => 10,
        'noviembre' => 11,
        'diciembre' => 12,
    ];

    /**
     * Patterns.
     *
     * @var array|string[]
     */
    protected array $patterns = [
        'folio' => '/(\d{2}[A-Z]{2}\d{7})/u',
        'rfc' => '/([A-Z]{3,4}[0-9]{6}[A-Z0-9]{3})/u',
        'name' => '/Nombre, Denominaci[oó6]n o Raz[óé]n social\s+(.+?)(?=\n)/u',
        'reviewed_at' => '/(\d{2}) de ([a-zñ]+) de (\d{4}),? a ?las (\d{2}:\d{2}) horas/u',
        'opinion' => '/sentidos?:? (POSITIVO|POSITIVA|NEGATIVO|NEGATIVA)/u'
    ];

    /**
     * Extract data from text.
     *
     * @param string $method
     * @param bool $retry
     * @return array
     */
    public function extract(string $method = 'text', bool $retry = false): array
    {
        if ($method === 'python') {
            $this->process = new Process([
                '/mnt/cloud1/venv/billhub/bin/python3',
                '/mnt/cloud1/projects/python/billhub-cv/main.py',
                "--file=$this->file",
                '--type=32d'
            ], null, [
                'PATH' => '/mnt/cloud1/venv/billhub/bin:' . getenv('PATH') // Adjust according to your setup
            ]);

            $this->process->run();

            $this->unlink();

            // Check if the process executed successfully
            if (!$this->process->isSuccessful()) {
                throw new \RuntimeException($this->process->getErrorOutput());
            }

            $output = $this->process->getOutput();



            $json = json_decode($output, true);

            if (empty($json)) {
                throw new RuntimeException('Error while parsing opinion');
            }

            $data = $json['data'];
            unset($json['data']);

            $this->sortDates($json);

            return [
                'method' => 'python',
                ...$data,
                ...$json,
                'reviewed_at' => Carbon::createFromFormat('Y-m-d H:i:s', $data['reviewed_at']),
            ];
        }

        do {

            if ($method === 'text') {
                $this->toText();
            }

            if ($method === 'ocr' || (empty($this->text) || str_starts_with($this->text, '01234546'))) {
                $method = 'ocr';
                $this->toImage();
            }

            $this->unlink();

            $data = ['method' => $method];

            foreach ($this->patterns as $key => $pattern) {
                if (preg_match($pattern, $this->text, $matches)) {
                    if ($key === 'reviewed_at') {
                        $data[$key] = $this->formatDatetime($matches);
                    } else {
                        $data[$key] = $matches[1] ?? null;
                    }
                }
            }

            $isDataIncomplete = count(array_diff(['method', 'folio', 'reviewed_at', 'opinion', 'rfc', 'name'], array_keys($data))) !== 0;

            if ($retry && $method === 'text' && $isDataIncomplete) {
                $method = 'ocr';
                continue;
            }

            break;

        } while (true);

        return $data;
    }

    /**
     * Sort obligation dates.
     *
     * @param $json
     * @return void
     */
    protected function sortDates(&$json): void
    {
        if (! isset($json['obligations'])) {
            return;
        }

        $json['due_since'] = null;

        $dates = [];
        $obligations = $json['obligations'];

        foreach ($obligations as $periods) {
            foreach ($periods as $period) {
                $date = Carbon::createFromFormat('m/Y', $period);
                $date->startOfMonth();
                if ($date) {
                    $dates[] = $date;
                }
            }
        }

        if (! empty($dates)) {
            // Sort dates ascending and get the oldest
            usort($dates, fn($a, $b) => $a->lt($b) ? -1 : 1);
            $oldestDate = $dates[0]->format('Y-m-d'); // format for DB date column

            // Example: updating a Report model instance
            $json['due_since'] = $oldestDate;
        }
    }

    /**
     * Format datetime as Carbon instance.
     *
     * @param array $matches
     * @return Carbon|null
     */
    protected function formatDatetime(array $matches): ?Carbon
    {
        if (count($matches) < 6) {
            return null;
        }

        [$day, $monthName, $year, $hour, $minute] = [
            (int) $matches[1],
            strtolower($matches[2]),
            (int) $matches[3],
            (int) $matches[4],
            (int) $matches[5],
        ];

        $month = $this->months[$monthName] ?? null;

        if ($month === null) {
            return null;
        }

        return Carbon::create($year, $month, $day, $hour, $minute, 0, 'America/Mexico_City');
    }
}
