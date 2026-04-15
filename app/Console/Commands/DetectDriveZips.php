<?php

namespace App\Console\Commands;

use Google\Service\Exception;
use Illuminate\Console\Command;
use App\Services\Google\DriveService;
use App\Jobs\ProcessDriveZip;
use Illuminate\Support\Facades\Log;

class DetectDriveZips extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drive:detect-zips';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detect and process ZIP files from Drive folder';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $drive = new DriveService('oauth');

        $folderId = config('services.google.drive.zip_folder_id');

        if (!$folderId) {
            $this->error("ZIP folder ID not configured.");
            return;
        }

        $this->info("Scanning folder tree starting at: {$folderId}");

        try {

            $this->scanFolder($drive, $folderId);

        } catch (\Throwable $e) {

            $this->error("ERROR: ".$e->getMessage());

            Log::error("ZIP DETECT ERROR", [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function scanFolder(DriveService $drive, string $folderId): void
    {
        $items = $drive->client()->files->listFiles([
            'q' => "'{$folderId}' in parents and trashed = false",
            'fields' => 'files(id,name,mimeType)',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ])->files ?? [];

        foreach ($items as $item) {

            // Si es carpeta → entrar
            if ($item->mimeType === 'application/vnd.google-apps.folder') {

                $this->line("📂 Entering folder: {$item->name}");

                $this->scanFolder($drive, $item->id);

                continue;
            }

            // Detectar ZIP
            $isZipByName = str_ends_with(strtolower($item->name), '.zip');
            $isZipByMime = $item->mimeType === 'application/zip';

            if ($isZipByName || $isZipByMime) {

                $this->info("ZIP FOUND → {$item->name}");

                ProcessDriveZip::dispatch(
                    $item->id,
                    $item->name,
                    $folderId
                );
            }
        }
    }
}
