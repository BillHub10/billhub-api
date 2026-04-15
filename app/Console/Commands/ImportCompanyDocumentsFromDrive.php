<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Google\DriveService;
use App\Services\Google\DriveCompanyDocumentImporter;
use Google\Service\Drive\DriveFile;

class ImportCompanyDocumentsFromDrive extends Command
{
    /**
     * php artisan documents:drive:import
     */
    protected $signature = 'documents:drive:import
                        {--folder= : Folder ID to scan}
                        {--file= : Import a single Drive file ID}';

    protected $description = 'Import CSF and 32D documents from Google Drive recursively';

    protected int $processed = 0;
    protected int $skipped = 0;

    public function __construct(
        protected DriveService $drive,
        protected DriveCompanyDocumentImporter $importer,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        // 🔥 MODO DEBUG: importar solo un archivo
        if ($fileId = $this->option('file')) {
            $this->info("Importing single file: {$fileId}");

            try {
                // Obtener metadata del archivo para saber su nombre
                $file = $this->drive->getFile($fileId);

                $this->line("📄 Processing: {$file->name}");

                $imported = $this->importer->importPdf($file->id, $file->name);

                if ($imported) {
                    $this->info("✅ File imported successfully");
                } else {
                    $this->warn("⚠️ File skipped (see logs)");
                }

            } catch (\Throwable $e) {
                $this->error($e->getMessage());
            }

            return;
        }

        // 🔁 MODO NORMAL: scan recursivo
        $rootFolderId = $this->option('folder')
            ?? config('services.google.drive.sat_documents_folder');

        if (!$rootFolderId) {
            $this->error('No folder ID provided.');
            return;
        }

        $this->info("Scanning Drive folder: {$rootFolderId}");
        $this->scanFolderRecursive($rootFolderId);

        $this->newLine();
        $this->info("Import finished.");
        $this->info("Processed: {$this->processed}");
        $this->info("Skipped: {$this->skipped}");
    }

    /**
     * Scan a folder recursively.
     */
    protected function scanFolderRecursive(string $folderId): void
    {
        $files = $this->drive->listFiles($folderId);

        foreach ($files as $file) {

            // 📁 Folder → recursion
            if ($file->mimeType === 'application/vnd.google-apps.folder') {
                $this->line("📁 Entering folder: {$file->name}");
                $this->scanFolderRecursive($file->id);
                continue;
            }

            // 📄 Only PDFs
            if ($file->mimeType !== 'application/pdf') {
                $this->skipped++;
                continue;
            }

            $this->line("📄 Processing: {$file->name}");

            try {
                $imported = $this->importer->importPdf($file->id, $file->name);

                if ($imported) {
                    $this->processed++;
                } else {
                    $this->skipped++;
                }
            } catch (\Throwable $e) {
                $this->error("Error importing {$file->name}: {$e->getMessage()}");
                $this->skipped++;
            }
        }
    }
}
