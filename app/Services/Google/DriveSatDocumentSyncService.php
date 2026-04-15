<?php

namespace App\Services\Google;

use App\Models\Company;
use App\Models\Document;
use Google\Service\Drive\DriveFile;
use Illuminate\Support\Str;

class DriveSatDocumentSyncService
{
    protected DriveService $drive;

    public function __construct(DriveService $drive)
    {
        $this->drive = $drive;
    }

    public function sync(): void
    {
        $rootFolderId = config('services.google.drive.sat_documents_folder');

        $this->scanFolderRecursive($rootFolderId);
    }

    /**
     * Scan folder recursively.
     */
    protected function scanFolderRecursive(string $folderId): void
    {
        $files = $this->drive->listFiles($folderId);

        foreach ($files as $file) {

            // Si es folder → seguir recursivamente
            if ($file->mimeType === 'application/vnd.google-apps.folder') {
                $this->scanFolderRecursive($file->id);
                continue;
            }

            // Solo PDFs
            if ($file->mimeType !== 'application/pdf') {
                continue;
            }

            $this->processPdf($file);
        }
    }

    /**
     * Process CSF or 32D PDF.
     */
    protected function processPdf(DriveFile $file): void
    {
        $fileName = Str::upper($file->name);

        // Detect type
        $type = null;

        if (Str::contains($fileName, ['32D', 'OPINION'])) {
            $type = '32d';
        }

        if (Str::contains($fileName, ['RFC', 'CSF', 'CONSTANCIA'])) {
            $type = 'csf';
        }

        if (!$type) {
            return;
        }

        // Detect RFC (regex SAT clásico)
        if (!preg_match('/[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}/', $fileName, $matches)) {
            return;
        }

        $rfc = $matches[0];

        $company = Company::where('rfc', $rfc)->first();

        if (!$company) {
            return;
        }

        if (Document::where('drive_id', $file->id)->exists()) {
            return;
        }

        $localPath = storage_path("app/tmp/{$file->id}.pdf");

        file_put_contents($localPath, $this->drive->download($file->id));

        Document::create([
            'company_id' => $company->id,
            'type' => $type,
            'drive_id' => $file->id,
            'file_path' => $localPath,
        ]);
    }
}
