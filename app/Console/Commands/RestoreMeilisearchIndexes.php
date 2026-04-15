<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;

class RestoreMeilisearchIndexes extends Command
{
    /**
     * Meilisearch client.
     *
     * @var ?Client
     */
    protected ?Client $client = null;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meilisearch:restore';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore Meilisearch indexes';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $this->client = new Client(
            config('scout.meilisearch.host'),
            config('scout.meilisearch.key')
        );

        $models = File::allFiles(app_path('Models'));

        foreach ($models as $model) {
            $class = $this->getClassFromFile($model->getPathname());
            $indexName = null;

            if ($class && class_exists($class)) {
                $instance = new $class();

                // Use class_uses_recursive to detect trait in inheritance chain
                $uses = class_uses_recursive($instance);

                if (in_array('Laravel\Scout\Searchable', $uses)) {
                    $indexName = method_exists($instance, 'searchableAs') ? $instance->searchableAs() : null;
                }
            }

            if (!empty($indexName)) {
                $this->info("$class found index $indexName.");
                $this->restoreIndex($indexName, $class);
            } else {
                $this->info("$class no index found.");
            }
        }
    }

    /**
     * Restore index.
     *
     * @param string $indexName
     * @param string $model
     * @return void
     */
    protected function restoreIndex(string $indexName, string $model): void
    {
        $index = null;

        try {
            $index = $this->client->index($indexName);
            $this->info("Deleting index $indexName");
            $index->delete();

            // Re-fetch the index object after deletion (Meilisearch automatically recreates it on import)
            $index = $this->client->index($indexName);
            $this->info("Re-fetched index $indexName");
        } catch (ApiException $e) {
            if ($e->getCode() === 404) {
                $this->warn("Index '$indexName' does not exist, creating it.");
                $this->client->createIndex($indexName);
                $index = $this->client->index($indexName);
            } else {
                $this->error("API Exception: " . $e->getMessage());
                return;
            }
        }

        $this->info("Reindexing $model...");
        Artisan::call('scout:import', ['model' => $model]);

        $instance = new $model();

        // Update sortable attributes if method exists
        if (method_exists($instance, 'getSortableAttributes')) {
            $sortable = $instance->getSortableAttributes();
            if (!empty($sortable)) {
                $index->updateSortableAttributes($sortable);
                $this->info("Updated sortable attributes for $indexName");
            }
        }

        // Update filterable attributes if method exists
        if (method_exists($instance, 'getFilterableAttributes')) {
            $filterable = $instance->getFilterableAttributes();
            if (!empty($filterable)) {
                $index->updateFilterableAttributes($filterable);
                $this->info("Updated filterable attributes for $indexName");
            }
        }

        // Here is the fix for ranking rules and typo tolerance
        $index->updateSettings([
            'rankingRules' => [
                'words',
                'typo',
                'proximity',
                'attribute',
                'exactness',
                'sort',
            ],
            'typoTolerance' => [
                'enabled' => true,
                'minWordSizeForTypos' => [
                    'oneTypo' => 2,
                    'twoTypos' => 14,
                ],
            ],
        ]);

        $this->info("Updated settings for $indexName");
    }

    /**
     * Helper to extract the full class name (including namespace) from a file.
     *
     * @param string $path
     * @return string|null
     */
    protected function getClassFromFile(string $path): ?string
    {
        $contents = file_get_contents($path);

        $namespace = null;
        $class = null;

        // Extract namespace
        if (preg_match('/namespace\s+(.+?);/', $contents, $matches)) {
            $namespace = $matches[1];
        }

        // Extract class name
        if (preg_match('/class\s+(\w+)/', $contents, $matches)) {
            $class = $matches[1];
        }

        if ($namespace && $class) {
            return $namespace . '\\' . $class;
        }

        return $class; // fallback, may be null
    }
}
