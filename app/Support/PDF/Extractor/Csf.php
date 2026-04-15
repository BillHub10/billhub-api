<?php

namespace App\Support\PDF\Extractor;

use Symfony\Component\Process\Process;

class Csf
{
    /**
     * Process.
     *
     * @var Process
     */
    protected Process $process;

    /**
     * Constructor.
     *
     * @param string $file
     */
    public function __construct(string $file)
    {
        $this->process = new Process([
            '/mnt/cloud1/venv/billhub/bin/python3',
            '/mnt/cloud1/projects/python/billhub-cv/main.py',
            "--file=$file",
            '--type=csf'
        ], null, [
            'PATH' => '/mnt/cloud1/venv/billhub/bin:' . getenv('PATH') // Adjust according to your setup
        ]);
    }

    /**
     * Make.
     *
     * @param string $file
     * @return self
     */
    public static function make(string $file): self
    {
        return new self($file);
    }

    /**
     * Extract data.
     *
     * @param bool $json
     * @return array|string|null
     */
    public function extract(bool $json = true): array|string|null
    {
        $this->process->run();

        // Check if the process executed successfully
        if (!$this->process->isSuccessful()) {
            throw new \RuntimeException($this->process->getErrorOutput());
        }

        // Return the output of the script
        $output = $this->process->getOutput();
        return $json ? json_decode($output, true) : $output;
    }
}
