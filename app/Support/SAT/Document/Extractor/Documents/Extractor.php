<?php

namespace App\Support\SAT\Document\Extractor\Documents;

use App\Facades\Camelot;
use Exception;
use MetoLabs\TextExtractor\TextExtractor;
use Spatie\PdfToImage\Exceptions\PageDoesNotExist;
use Spatie\PdfToImage\Exceptions\PdfDoesNotExist;
use Spatie\PdfToText\Exceptions\PdfNotFound;
use thiagoalessio\TesseractOCR\TesseractOcrException;

abstract class Extractor
{
    /**
     * File path.
     *
     * @var string
     */
    protected string $file;

    /**
     * File path.
     *
     * @var array
     */
    protected array $options;

    /**
     * Table headers mapping.
     *
     * @var array
     */
    protected array $headers = [];

    /**
     * Extracted data.
     *
     * @var array
     */
    protected array $extracted = [];

    /**
     * Data.
     *
     * @var array
     */
    public array $data = [];

    /**
     * Extracted text.
     *
     * @var string|null
     */
    protected ?string $text = null;

    /**
     * Extracted tables.
     *
     * @var array
     */
    protected array $tables = [];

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
     * Make instance.
     *
     * @param string $file
     * @param array $options
     * @return static
     */
    public static function make(string $file, array $options = []): static
    {
        return new static($file, $options);
    }

    /**
     * Perform full extraction (text + tables).
     *
     * @return $this
     * @throws PageDoesNotExist
     * @throws PdfDoesNotExist
     * @throws PdfNotFound
     * @throws TesseractOcrException
     */
    public function extract(): self
    {
        $this->text = $this->extractText();
        $this->tables = $this->extractTables();

        if (method_exists($this, 'before')) {
            $this->before();
        }

        $this->extractData();

        if (method_exists($this, 'after')) {
            $this->after();
        }

        return $this;
    }

    /**
     * Extract data by identifying tables using header mappings.
     *
     * @return void
     */
    protected function extractData(): void
    {
        $tables = $this->parseTables($this->tables);
        $tables = $this->mapTables($tables);
        $tables = $this->applyNormalizers($tables);

        $this->extracted = [...$this->extracted, ...$tables];
        $this->data = $this->applyMutators($this->extracted);
    }

    /**
     * Extract raw text only.
     *
     * @return string
     * @throws PageDoesNotExist
     * @throws PdfDoesNotExist
     * @throws PdfNotFound
     * @throws TesseractOcrException
     */
    public function extractText(): string
    {
        return TextExtractor::make($this->file)->extract()->getText();
    }

    /**
     * Extract tables.
     *
     * @return array
     */
    public function extractTables(): array
    {
        return $this->flattenTables(Camelot::extract('array', $this->file));
    }

    /**
     * Flatten Camelot table structure into a plain list of tables.
     *
     * @param array $tables
     * @return array
     */
    protected function flattenTables(array $tables): array
    {
        $flat = [];

        if (!isset($tables['pages']) || !is_array($tables['pages'])) {
            return $flat;
        }

        foreach ($tables['pages'] as $page) {
            if (! isset($page['tables'])) {
                continue;
            }

            foreach ($page['tables'] as $table) {
                $flat[] = $table;
            }
        }

        return $flat;
    }

    /**
     * Parse tables.
     *
     * @param array $tables
     * @return array
     */
    protected function parseTables(array $tables): array
    {
        $result = [];

        foreach ($tables as $table) {
            if (count($table) < 1) continue;

            // Skip empty or invalid tables
            if (count($table) === 1 && count($table[0]) === 1 && trim($table[0][0]) === '') {
                continue;
            }

            // Extract header (first row)
            $header = trim($table[0][0] ?? '');
            $header = rtrim($header, ':');

            // Detect if this is a matrix table:
            // If the first row has more than 2 columns, or
            // if a majority of rows have same column count > 2
            $columnCounts = array_map('count', $table);
            $maxColumns = max($columnCounts);

            if ($maxColumns > 2 && $this->isMatrixTable($columnCounts, $maxColumns)) {
                // Parse as matrix table
                $parsed = [];

                // The first row is header — for matrices, usually multiple columns in first row
                // Start parsing from row 1 onward
                for ($i = 1; $i < count($table); $i++) {
                    $row = $table[$i];
                    if (count($row) < 1) continue;

                    $rowKey = trim($row[0]);
                    if ($rowKey === '') continue;

                    // The rest columns are values, filter empty strings
                    $rowValues = array_slice($row, 1);
                    $rowValues = array_filter(array_map('trim', $rowValues), fn($v) => $v !== '');

                    $parsed[] = [
                        'key' => $rowKey,
                        'values' => array_values($rowValues),
                    ];
                }

                $result[$header] = $parsed;
                continue;
            }

            // Single-column
            if (count($table[0]) === 1 && count($table) > 1) {
                $result[$header] = implode("\n", array_map(fn($row) => trim($row[0]), array_slice($table, 1)));
                continue;
            }

            $result[$header] = [];

            for ($i = 1; $i < count($table); $i++) {
                $row = $table[$i];

                if (count($row) === 2) {
                    // Parse key side
                    $keyPart = trim($row[0]);
                    if (strpos($keyPart, ':') !== false) {
                        [$key, $valueForKey] = array_map('trim', explode(':', $keyPart, 2));
                    } else {
                        $key = rtrim($keyPart, ':');
                        $valueForKey = '';
                    }

                    // Parse value side
                    $valuePart = trim($row[1]);
                    if (strpos($valuePart, "\n") !== false) {
                        [$maybeValue, $maybeKeyLine] = array_map('trim', explode("\n", $valuePart, 2));

                        if (preg_match('/^(.+):$/', $maybeKeyLine, $matches)) {
                            $subKey = trim($matches[1]);
                            $subValue = $maybeValue;
                        } else {
                            $subKey = '';
                            $subValue = $valuePart;
                        }
                    } elseif (strpos($valuePart, ':') !== false) {
                        [$subKey, $subValue] = array_map('trim', explode(':', $valuePart, 2));
                    } else {
                        $subKey = '';
                        $subValue = $valuePart;
                    }

                    if ($subKey !== '') {
                        $result[$header][$key] = $valueForKey !== '' ? $valueForKey : null;
                        $result[$header][$subKey] = $subValue;
                    } else {
                        if ($valueForKey !== '') {
                            $result[$header][$key] = $valueForKey;
                        } else {
                            $result[$header][$key] = $valuePart;
                        }
                    }
                }
            }
        }

        // Remove null values
        foreach ($result as &$section) {

            if (!is_array($section) || !is_object($section)) {
                continue;
            }

            foreach ($section as $k => $v) {
                if ($v === null) {
                    unset($section[$k]);
                }
            }
        }

        return $result;
    }

    /**
     * Detect if a table is a matrix by checking if the majority of rows have the same column count equal to maxColumns.
     *
     * @param array $columnCounts
     * @param int $maxColumns
     * @return bool
     */
    protected function isMatrixTable(array $columnCounts, int $maxColumns): bool
    {
        $countRows = count($columnCounts);
        $rowsWithMaxCols = count(array_filter($columnCounts, fn($c) => $c === $maxColumns));

        // Threshold: more than 70% of rows have max columns count
        return ($rowsWithMaxCols / $countRows) > 0.7;
    }

    /**
     * Map fields keys.
     *
     * @param array $extracted
     * @return array
     */
    protected function mapKeys(array $extracted): array
    {
        $mapped = [];

        foreach ($extracted as $key => $value) {
            $k = strtolower(trim($key));
            $k = rtrim($k, ':');

            // If key contains colon but no value, split inside keys too

            if (isset($this->keys[$k])) {
                $mappedKey = $this->keys[$k];
            } else {
                $mappedKey = str_replace(' ', '_', $k);
            }

            $mapped[$mappedKey] = $value;
        }

        return $mapped;
    }

    /**
     * Map tables.
     *
     * @param array $tables
     * @return array
     */
    protected function mapTables(array $tables): array
    {
        $mapped = [];

        foreach ($tables as $rawHeader => $content) {
            $headerKey = mb_strtolower(trim($rawHeader));
            $headerKey = rtrim($headerKey, ':');

            $mappedKey = $this->headers[$headerKey] ?? str_replace(' ', '_', $headerKey);

            if (is_array($content) || is_object($content)) {
                $mapped[$mappedKey] = $this->mapKeys($content);
            } else {
                $mapped[$mappedKey] = $content;
            }
        }

        return $mapped;
    }

    /**
     * Apply mutators.
     *
     * @param array $extracted
     * @return array
     */
    protected function applyMutators(array $extracted): array
    {
        $flat = [];

        $flatExtracted = [];
        foreach ($extracted as $sectionKey => $section) {
            if (! is_array($section)) {
                $flatExtracted[$sectionKey] = $section;
                continue;
            }

            foreach ($section as $key => $value) {
                $flatExtracted[$key] = $value;
            }
        }

        foreach (get_class_methods($this) as $method) {
            if (preg_match('/^set(.+)Attribute$/', $method, $matches)) {
                $originalKey = strtolower(
                    preg_replace(
                        ['/([a-z])([A-Z])/', '/([a-zA-Z])([0-9])/'],
                        ['$1_$2', '$1_$2'],
                        $matches[1]
                    )
                );

                $value = $flatExtracted[$originalKey] ?? null;

                $transformed = $this->{$method}($value);

                $flat[$originalKey] = is_null($transformed) ? $value : $transformed;
            }
        }

        return $flat;
    }

    /**
     * Apply normalizers.
     *
     * @param array $tables
     * @return array
     */
    protected function applyNormalizers(array $tables): array
    {
        foreach ($tables as $tableName => $tableData) {
            if (empty($tableData) || !is_array($tableData)) {
                continue;
            }

            $method = 'normalize' . str_replace(' ', '', ucwords(str_replace('_', ' ', $tableName)));

            if (method_exists($this, $method)) {
                $tables[$tableName] = $this->{$method}($tableData);
            }
        }

        return $tables;
    }

    /**
     * Get cleaned data.
     *
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Get the extracted data.
     *
     * @param string|null $key
     * @return mixed
     */
    public function getExtracted(?string $key = null): mixed
    {
        if (! is_null($key)) {
            return $this->extracted[$key] ?? null;
        }

        return $this->extracted;
    }

    /**
     * Get tables.
     *
     * @return array
     */
    public function getTables(): array
    {
        return $this->tables;
    }

    /**
     * Get text.
     *
     * @return string|null
     */
    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * Serialize.
     *
     * @return array
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Allow access via property to data.
     *
     * @throws Exception
     */
    public function __get($name)
    {
        if ($name === 'data') {
            return $this->data;
        }

        return null;
    }

    /**
     * Optional isset support.
     *
     * @param $name
     * @return bool
     */
    public function __isset($name)
    {
        return $name === 'data' && isset($this->data);
    }
}
