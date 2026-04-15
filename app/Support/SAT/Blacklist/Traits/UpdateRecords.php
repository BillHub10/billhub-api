<?php

namespace App\Support\SAT\Blacklist\Traits;

use Exception;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;

trait UpdateRecords
{
    /**
     * Map statuses.
     *
     * @var array<string, string>
     */
    protected static array $mapStatuses = [
        // Article 69
        'exigibles' => 'enforceable',
        'firmes' => 'finalized',
        'sentencias' => 'sentenced',
        'no localizados' => 'unlocatable',
        // Article 69B
        'presunto' => 'alleged',
        'desvirtuado' => 'cleared',
        'definitivo' => 'definitive',
        'sentencia favorable' => 'favorable_sentence',
    ];

    /**
     * Map raw client data keys to model attributes.
     *
     * @param array $data Raw data (e.g., from CSV or API).
     * @return array Mapped data with model attribute keys.
     * @throws Exception
     */
    public static function mapFromClient(array $data): array
    {
        $mapped = [];

        // The model using this trait must define $fieldMap array
        if (! property_exists(static::class, 'fieldMap')) {
            throw new Exception('Field map not defined on ' . static::class);
        }

        foreach (static::$fieldMap as $rawKey => $modelKey) {

            $value = $data[$rawKey] ?? null;

            if ($modelKey === 'status') {
                $value = mb_strtolower($value);
                $value = self::$mapStatuses[$value];
            } else if ($value && str_ends_with($modelKey, '_at')) {
                try {
                    $value = Carbon::createFromFormat(
                        'd/m/Y', $value,
                        'America/Mexico_City'
                    )->startOfDay()->format('Y-m-d');
                } catch (Exception $e) {
                    $value = null;
                }
            }

            if (isset($mapped[$modelKey])) {
                continue;
            }

            $mapped[$modelKey] = is_string($value) ? trim($value) : $value;
        }

        return $mapped;
    }

    /**
     * Update all records in the blacklist table from raw data items.
     *
     * This will truncate the table and reinsert all mapped records.
     *
     * @return void
     * @throws Exception
     */
    public static function updateAllRecords(): void
    {
        $client = static::client();

        $reflection = new ReflectionClass($client);

        $methods = collect($reflection->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn($method) =>
                $method->class === $reflection->getName() &&
                !$method->isConstructor() &&                 // skip constructor
                strpos($method->name, '__') !== 0     // skip magic methods
            )
            ->pluck('name');

        if ($methods->contains('full')) {
            $methods = collect(['full']);
        }

        foreach ($methods->all() as $method) {
            self::updateRecords($method);
        }
    }

    /**
     * Update all records in the blacklist table from raw data items.
     *
     * This will truncate the table and reinsert all mapped records.
     *
     * @param string $status
     * @return void
     * @throws Exception
     */
    public static function updateRecords(string $status): void
    {
        $list = static::client();

        $client = $list->{$status}();

        $records = $client->get();

        $md5 = $client->getMd5();

        $currentMd5 = self::query()->when($status !== 'full', function (Builder $builder) use ($status) {
            return $builder->where('status', $status);
        })->value('file_md5');

        if ($md5 === $currentMd5) {
            return;
        }

        $publicationDate = $client->getPublicationDate();

        $model = new self();

        $data = $records
            ->map(function ($record, $index) use ($model, $md5, $publicationDate) {
                $normalized = collect((array) $record)->mapWithKeys(function ($value, $key) {
                    $key = Str::lower($key);
                    $key = Str::ascii($key);
                    return [$key => $value];
                })->all();

                $item = self::mapFromClient($normalized);
                // If 'id' is missing or empty, assign the index as id
                if (empty($item['index'])) {
                    $item['index'] = $index + 1;
                }

                // Set UUID
                if (!$model->getIncrementing() && $model->getKeyType() === 'string') {
                    $item['id'] = Str::orderedUuid();
                }

                if (empty($item['file_md5'])) {
                    $item['file_md5'] = $md5;
                }

                if (empty($item['file_updated_at'])) {
                    $item['file_updated_at'] = $publicationDate;
                }

                if (isset($item['person_type'])) {
                    $item['person_type'] = $item['person_type'] === 'M' ?
                        'legal_entity' : ($item['person_type'] === 'F' ? 'individual' : null);
                }

                // Set timestamps
                if ($model->timestamps) {
                    $item['created_at'] = Carbon::now();
                    $item['updated_at'] = Carbon::now();
                }

                return $item;
            })
            ->values()
            ->all();

        if ($status === 'full') {
            static::truncate();
        } else {
            static::where('status', $status)->delete();
        }

        foreach (array_chunk($data, 1000) as $chunk) {
            static::insert($chunk);
        }
    }
}
