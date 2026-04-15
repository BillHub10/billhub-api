<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Google\DriveSatDocumentSyncService;

class SyncDriveSatDocuments extends Command
{
    protected $signature = 'documents:drive:sync';

    protected $description = 'Sync CSF and 32D documents from Google Drive';

    public function handle(): void
    {
        $this->info('Scanning Google Drive...');

        app(DriveSatDocumentSyncService::class)->sync();

        $this->info('Drive sync completed.');
    }
}
