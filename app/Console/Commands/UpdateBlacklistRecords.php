<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SAT\Article69;
use App\Models\SAT\Article69B;
use Exception;

class UpdateBlacklistRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sat:blacklist:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update SAT blacklist records for Article 69 and 69B';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->info('Starting update for Article 69 records...');
        try {
            Article69::updateAllRecords();
            Article69::query()->searchable();
            $this->info('Article 69 update completed.');
        } catch (Exception $e) {
            $this->error("Failed to update Article 69: {$e->getMessage()}");
        }

        $this->info('Starting update for Article 69B records...');
        try {
            Article69B::updateAllRecords();
            Article69B::query()->searchable();
            $this->info('Article 69B update completed.');
        } catch (Exception $e) {
            $this->error("Failed to update Article 69B: {$e->getMessage()}");
        }
    }
}
