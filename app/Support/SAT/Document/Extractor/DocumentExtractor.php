<?php


namespace App\Support\SAT\Document\Extractor;

use App\Support\SAT\Document\Extractor\Documents\Csf;
use App\Support\SAT\Document\Extractor\Documents\Opinion32D;

class DocumentExtractor
{
    /**
     * File path.
     *
     * @var string
     */
    protected string $file;

    /**
     * Options.
     *
     * @var array
     */
    protected array $options;

    /**
     * Constructor.
     *
     * @param string $file
     * @param array $options
     */
    public function __construct(string $file, array $options = [])
    {
        $this->file = $file;
        $this->options = $options;
    }

    /**
     * Make.
     *
     * @param string $file
     * @param array $options
     * @return self
     */
    public static function make(string $file, array $options = []): self
    {
        return new self($file, $options);
    }

    /**
     * Extract opinion 32-D data.
     *
     * @return Opinion32D
     */
    public function opinion32d(): Opinion32D
    {
        return new Opinion32D($this->file, $this->options);
    }

    /**
     * Extract "Constancia de Situación Fiscal" data.
     *
     * @return Csf
     */
    public function csf(): Csf
    {
        return new Csf($this->file, $this->options);
    }
}
