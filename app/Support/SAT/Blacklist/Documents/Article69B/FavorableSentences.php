<?php

namespace App\Support\SAT\Blacklist\Documents\Article69B;

use App\Support\SAT\Blacklist\CsvFile;
use Carbon\Carbon;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use Symfony\Component\DomCrawler\Crawler;

class FavorableSentences extends CsvFile
{
    /**
     * Get CSV file URL.
     *
     * @return string
     */
    protected function getUrl(): string
    {
        return 'http://omawww.sat.gob.mx/cifras_sat/Documents/SentenciasFavorables.csv';
    }

    /**
     * Get publication URL.
     *
     * @return string
     */
    protected function getPublicationUrl(): string
    {
        return 'http://omawww.sat.gob.mx/cifras_sat/Paginas/DatosAbiertos/contribuyentes_publicados.html';
    }

    /**
     * Get publication date.
     *
     * @return Carbon|null
     * @throws GuzzleException
     */
    public function getPublicationDate(): ?Carbon
    {
        $crawler = new Crawler($this->http->get($this->getPublicationUrl())->getBody()->getContents());

        preg_match('/\(Artículo 69-B del Código Fiscal de la Federación\).*?Información actualizada al (\d{1,2} de [a-záéíóú]+ de \d{4})/isu',
            $crawler->html(),
            $matches
        );

        if (isset($matches[1])) {
            return parse_spanish_date($matches[1], 'America/Mexico_City');
        }

        return null;
    }

    /**
     * Get the CSV as a collection of rows.
     *
     * @param int $rowsToSkip
     * @return Collection
     * @throws GuzzleException|Exception
     */
    public function get(int $rowsToSkip = 3): Collection
    {
        return $this->getRows($rowsToSkip);
    }
}
