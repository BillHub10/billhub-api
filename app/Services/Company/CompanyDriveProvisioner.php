<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Services\Google\DriveService;
use Carbon\Carbon;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception;

class CompanyDriveProvisioner
{
    /**
     * @var DriveService
     */
    protected DriveService $drive;

    /**
     * Bank folders to create.
     *
     * @var string[]
     */
    protected array $banks = [
        'AFIRME',
        'BAJIO',
        'BANORTE',
        'BANREGIO',
        'BBVA',
        'HSBC',
        'SANTANDER',
        'SCOTIABANK',
    ];

    /**
     * Constructor.
     */
    public function __construct(DriveService $drive)
    {
        $this->drive = $drive;
    }

    /**
     * Create Drive folders for an internal company.
     *
     * - Creates the company folder inside "Movimientos"
     * - Creates one folder per bank inside the company folder
     * - Adds metadata (appProperties) to each folder:
     *     • company: { type: "company", company_id }
     *     • bank folder: { type: "bank", company_id, bank }
     *
     * @param Company $company
     * @return void
     * @throws Exception
     */
    public function provision(Company $company): void
    {
        if (! $company->is_internal || ! $company->is_active) {
            return;
        }

        $rootFolderId = $this->drive->getTransactionsRootFolder();
        $folderName   = "{$company->name} - {$company->rfc}";

        $companyFolder = $this->drive->findFolderByAppProperties(
            [
                'type'       => 'company',
                'company_id' => $company->id,
            ],
            $rootFolderId
        );

        if (! $companyFolder) {
            $companyFolder = $this->drive->client()->files->create(
                new DriveFile([
                    'name' => $folderName,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => [$rootFolderId],
                    'appProperties' => [
                        'type' => 'company',
                        'company_id' => $company->id,
                    ],
                ]),
                [
                    'fields' => 'id, name, appProperties',
                    'supportsAllDrives' => true,
                ]
            );
        }

        if ($company->google_drive_folder_id !== $companyFolder->id) {
            $company->google_drive_folder_id = $companyFolder->id;
            $company->saveQuietly();
        }

        foreach ($this->banks as $bankName) {

            $bank = strtoupper($bankName);

            $bankFolder = $this->ensureFolder(
                [
                    'type'       => 'bank',
                    'company_id' => $company->id,
                    'bank'       => $bank,
                ],
                $companyFolder->id,
                $bankName
            );

            $year = now()->year;

            for ($month = 1; $month <= 12; $month++) {

                $date = Carbon::create($year, $month, 1);

                $periodName = strtoupper($date->locale('es')->translatedFormat('F Y'));
                $periodKey  = $date->format('Y-m');

                $this->ensureFolder(
                    [
                        'type'       => 'period',
                        'company_id' => $company->id,
                        'bank'       => $bank,
                        'period'     => $periodKey,
                    ],
                    $bankFolder->id,
                    $periodName
                );
            }
        }
    }

    /**
     * Build period folder name.
     *
     * @param Carbon $date
     * @return string
     */
    protected function getPeriodFolderName(Carbon $date): string
    {
        return strtoupper($date->locale(config('app.locale'))->translatedFormat('F Y'));
    }

    /**
     * Ensure folder exists (idempotent).
     *
     * @param array $properties
     * @param string $parentId
     * @param string $name
     * @return DriveFile
     * @throws Exception
     */
    protected function ensureFolder(array $properties, string $parentId, string $name): DriveFile
    {
        $folder = $this->drive->findFolderByAppProperties($properties, $parentId);

        if ($folder) {
            return $folder;
        }

        return $this->drive->client()->files->create(
            new DriveFile([
                'name' => $name,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentId],
                'appProperties' => $properties,
            ]),
            [
                'fields' => 'id, name, appProperties',
                'supportsAllDrives' => true,
            ]
        );
    }
}
