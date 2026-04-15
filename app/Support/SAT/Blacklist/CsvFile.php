<?php

namespace App\Support\SAT\Blacklist;

use Carbon\Carbon;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use RuntimeException;

abstract class CsvFile
{
    /**
     * File MD5.
     *
     * @var string|null
     */
    protected ?string $md5 = null;

    /**
     * Http client (Guzzle).
     *
     * @var HttpClient
     */
    protected HttpClient $http;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->http = new HttpClient(['verify' => false]);
    }

    /**
     * Get the rows as a collection.
     *
     * @param int $rowsToSkip
     * @return Collection
     */
    abstract public function get(int $rowsToSkip): Collection;

    /**
     * Get the URL of the CSV file to download.
     *
     * @return string The URL of the CSV file.
     */
    abstract protected function getUrl(): string;

    /**
     * Get the publication URL.
     *
     * @return string
     */
    abstract protected function getPublicationUrl(): string;

    /**
     * Get publication date.
     *
     * @return Carbon
     */
    abstract protected function getPublicationDate(): mixed;

    /**
     * Downloads the CSV file to the specified destination path.
     *
     * @param string $destination The full path where the CSV file should be saved.
     *
     * @throws RuntimeException|GuzzleException
     */
    public function download(string $destination): void
    {
        $response = $this->http->get($this->getUrl(), ['sink' => $destination]);

        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException("Failed to download file from {$this->getUrl()}");
        }

        $this->md5 = md5_file($destination);
    }

    /**
     * Downloads the CSV file, parses it, and returns its contents as a Laravel Collection of objects.
     *
     * Each row is converted to an object where properties correspond to CSV headers.
     *
     * @param int $headerRowIndex
     * @param string $encoding
     * @return Collection
     * @throws Exception
     * @throws GuzzleException
     */
    public function getRows(int $headerRowIndex = 1, string $encoding = 'ISO-8859-1'): Collection
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'sat_csv_');
        $this->download($tempFile);

        $reader = new Csv();
        $reader->setInputEncoding($encoding);
        $reader->setDelimiter(',');
        $reader->setEnclosure('"');
        $reader->setSheetIndex(0);
        $spreadsheet = $reader->load($tempFile);

        $worksheet = $spreadsheet->getActiveSheet();
        $rows = [];

        $rowIterator = $worksheet->getRowIterator();

        $headers = [];
        $currentRow = 0;
        $readData = false;

        foreach ($rowIterator as $row) {
            $currentRow++;

            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);

            $cells = [];
            foreach ($cellIterator as $cell) {
                $cells[] = $cell->getValue();
            }

            if ($currentRow < $headerRowIndex) {
                // Skip rows before header
                continue;
            }

            if ($currentRow === $headerRowIndex) {
                // Normalize and clean headers
                $headers = array_map(function ($header) {
                    $header = $header ?? '';

                    $header = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $header);

                    $header = preg_replace('/[^a-zA-Z ]/', '', $header);

                    $header = preg_replace('/\s+/', ' ', $header);
                    $header = trim($header);

                    return $header;
                }, $cells);

                $readData = true;
                continue;
            }

            if ($readData) {
                // Data rows start after header
                if (count($cells) !== count($headers)) {
                    // skip rows with unexpected column count
                    continue;
                }

                $rows[] = (object) array_combine($headers, $cells);
            }
        }

        unlink($tempFile);

        return collect($rows);
    }

    /**
     * Get CSV file MD5.
     *
     * @return string
     */
    public function getMd5(): string
    {
        return $this->md5;
    }
}
