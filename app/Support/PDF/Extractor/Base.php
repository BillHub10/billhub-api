<?php

namespace App\Support\PDF\Extractor;

use Closure;

use Illuminate\Support\Str;
use Spatie\PdfToImage\Exceptions\PageDoesNotExist;
use Spatie\PdfToImage\Exceptions\PdfDoesNotExist;
use Spatie\PdfToText\Exceptions\PdfNotFound;
use Spatie\PdfToText\Pdf;
use Spatie\PdfToImage\Pdf as PdfToImage;
use Symfony\Component\Process\Process;

class Base
{
    /**
     * File.
     *
     * @var string $file
     */
    protected string $file;

    /**
     * Text.
     *
     * @var ?string $text
     */
    public ?string $text = null; // FIX

    /**
     * PDF.
     *
     * @var Pdf
     */
    protected Pdf $pdf;

    /**
     * Constructor.
     *
     * @param string $file
     * @param array $options
     * @param int $timeout
     * @throws PdfNotFound
     */
    public function __construct(string $file, array $options = [], int $timeout = 60)
    {
        $this->setFile($file);
        $this->pdf = (new Pdf($this->getBinPath('pdftotext')))
            ->setOptions($options)
            ->setTimeout($timeout)
            ->setPdf($this->file);
    }

    /**
     * Set file.
     *
     * @param string $file
     * @return self
     */
    public function setFile(string $file): self
    {
        if (Str::endsWith('.pdf', $file)) {
            $this->file = $file;
            return $this;
        }

        $renamed = "$file.pdf";

        copy($file, $renamed);

        $this->file = $renamed;

        return $this;
    }

    /**
     * Transform to text.
     *
     * @param Closure|null $callback
     * @return $this
     */
    public function toText(?Closure $callback = null): self
    {
        $this->text = $this->pdf->text($callback);
        return $this;
    }

    /**
     * Transform specified pages to image and extract text using OCR.
     *
     * @param array|null $pages Page numbers to extract (e.g., [1, 3, 5]). If null, all pages are processed.
     * @return $this
     * @throws PdfDoesNotExist|PageDoesNotExist
     */
    public function toImage(array $pages = null): self
    {
        $this->text = '';
        $pdf = new PdfToImage($this->file);
        $totalPages = $pdf->getNumberOfPages();

        // Use all pages if none specified, otherwise filter invalid ones
        $pagesToProcess = $pages
            ? array_filter($pages, fn($page) => $page >= 1 && $page <= $totalPages)
            : range(1, $totalPages);

        foreach ($pagesToProcess as $pageNumber) {
            $tempImage = tempnam(sys_get_temp_dir(), 'pdf_page_') . '.jpg';

            try {
                $pdf->setPage($pageNumber)->saveImage($tempImage);
                $this->text .= $this->extractImageText($tempImage);
            } finally {
                if (file_exists($tempImage)) {
                    unlink($tempImage);
                }
            }
        }

        return $this;
    }

    /**
     * Remove file after extraction.
     *
     * @return void
     */
    protected function unlink(): void
    {
        unlink($this->file);
    }

    /**
     * Extract text from an image using Tesseract OCR.
     *
     * @param string $filePath
     * @return string
     */
    protected function extractImageText(string $filePath): string
    {
        $tesseractBin = $this->getBinPath('tesseract');

        $process = new Process([
            $tesseractBin,
            $filePath,
            'stdout',
            '-l',
            'spa',
            '--oem',
            '1',
            '--psm',
            '6',
        ]);

        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : '';
    }


    /**
     * Make.
     *
     * @param string $file
     * @param array $options
     * @param int $timeout
     * @return self
     * @throws PdfNotFound
     */
    public static function make(string $file, array $options = [], int $timeout = 60): static
    {
        return new static($file, $options, $timeout);
    }

    /**
     * Bin path.
     *
     * @param string|null $path
     * @return string|null
     */
    public function getBinPath(?string $path = null): ?string
    {
        if (! is_null($path)) {
            return $path;
        }

        return 'pdftotext';
    }
}
