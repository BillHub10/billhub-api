<?php

namespace App\Services\Google;

use Google\Service\Exception;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Psr\Http\Message\StreamInterface;

class DriveService
{
    /** @var Drive */
    protected Drive $drive;

    /**
     * DriveService constructor.
     *
     * Initializes Google Drive client using the service account credentials.
     */
    public function __construct(?string $mode = 'service')
    {
        $client = new Client();

        if ($mode === 'oauth') {

            $client->setClientId(config('services.google.gcp.oauth.client_id'));
            $client->setClientSecret(config('services.google.gcp.oauth.client_secret'));

            $client->fetchAccessTokenWithRefreshToken(
                config('services.google.gcp.oauth.refresh_token')
            );

        } else {

            $path = config('services.google.gcp.credentials');

            if (!file_exists($path)) {
                throw new Exception("Service account file not found: {$path}");
            }

            $json = json_decode(file_get_contents($path), true);

            if (($json['type'] ?? null) !== 'service_account') {
                throw new Exception("Invalid service account JSON");
            }

            $client->setAuthConfig($path);
        }

        $client->addScope(Drive::DRIVE);

        $this->drive = new Drive($client);
    }

    /**
     * List all files inside a specific folder.
     *
     * @param string $folderId The Google Drive folder ID.
     * @return array<int, DriveFile>
     * @throws Exception
     */
    public function listFiles(string $folderId): array
    {
        $files = [];
        $pageToken = null;

        do {
            $response = $this->drive->files->listFiles([
                'q' => "'{$folderId}' in parents and trashed = false",
                'fields' => 'nextPageToken, files(id, name, mimeType)',
                'pageSize' => 1000,
                'pageToken' => $pageToken,
                'supportsAllDrives' => true,
                'includeItemsFromAllDrives' => true,
                'corpora' => 'allDrives',
            ]);

            $files = array_merge($files, $response->files);
            $pageToken = $response->getNextPageToken();

        } while ($pageToken);

        return $files;
    }

    /**
     * List all subfolders inside a specific folder.
     *
     * @param string $folderId
     * @return array<int, DriveFile>
     * @throws Exception
     */
    public function listFolders(string $folderId): array
    {
        $results = $this->drive->files->listFiles([
            'q'      => "'{$folderId}' in parents and trashed = false and mimeType = 'application/vnd.google-apps.folder'",
            'fields' => 'files(id, name, mimeType, createdTime)',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ]);

        return $results->files ?? [];
    }

    /**
     * Recursively list all items (files and folders) under a folder.
     *
     * @param string $folderId
     * @return array<string, mixed>
     *
     * Structure:
     * [
     *   'id' => folderId,
     *   'name' => 'Folder name',
     *   'folders' => [...],
     *   'files' => [...]
     * ]
     * @throws Exception
     */
    public function listRecursive(string $folderId): array
    {
        $folder = $this->drive->files->get($folderId, [
            'fields' => 'id, name'
        ]);

        $subFolders = $this->listFolders($folderId);
        $files = array_filter(
            $this->listFiles($folderId),
            fn($f) => $f->mimeType !== 'application/vnd.google-apps.folder'
        );

        $tree = [
            'id'      => $folder->id,
            'name'    => $folder->name,
            'folders' => [],
            'files'   => $files
        ];

        foreach ($subFolders as $subFolder) {
            $tree['folders'][] = $this->listRecursive($subFolder->id);
        }

        return $tree;
    }

    /**
     * Get the Google Drive root folder "Movimientos".
     *
     * @return string Folder ID
     */
    public function getTransactionsRootFolder(): string
    {
        return config('services.google.drive.transactions_folder_id');
    }

    /**
     * Get files modified in the last X minutes along with parent metadata.
     *
     * @param int $minutes
     * @return array<int, array>
     * @throws Exception
     */
    public function getRecentFiles(int $minutes = 2): array
    {
        $time = now()->subMinutes($minutes)->toIso8601String();

        $results = $this->drive->files->listFiles([
            'q' => "createdTime > '{$time}' and trashed = false and mimeType != 'application/vnd.google-apps.folder'",
            'fields' => 'files(id, name, parents, mimeType, createdTime, modifiedTime)',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
            'corpora' => 'allDrives',
        ]);

        $files = [];

        foreach ($results->files ?? [] as $file) {
            $files[] = $this->getFileWithParentMetadata($file->id);
        }

        return $files;
    }

    /**
     * Get file metadata from Drive.
     *
     * @param string $fileId
     * @return DriveFile
     * @throws Exception
     */
    public function getFile(string $fileId): DriveFile
    {
        return $this->drive->files->get($fileId, [
            'fields' => 'id,name,mimeType'
        ]);
    }

    /**
     * Get file with parent metadata.
     *
     * @param string $fileId
     * @return array
     * @throws Exception
     */
    public function getFileWithParentMetadata(string $fileId): array
    {
        $file = $this->drive->files->get($fileId, [
            'fields' => 'id,name,parents,mimeType,createdTime,modifiedTime,owners(emailAddress),lastModifyingUser(emailAddress)'
        ]);

        $parentId = $file->parents[0] ?? null;

        $parent = null;
        if ($parentId) {
            $parent = $this->drive->files->get($parentId, [
                'fields' => 'id,name,appProperties'
            ]);
        }

        return [
            'file'   => $file,
            'parent' => $parent,
        ];
    }

    /**
     * Find folder.
     *
     * @param array $properties
     * @param string $parentId
     * @return DriveFile|null
     * @throws Exception
     */
    public function findFolderByAppProperties(array $properties, string $parentId): ?DriveFile
    {
        $conditions = [
            "mimeType = 'application/vnd.google-apps.folder'",
            "'{$parentId}' in parents",
            'trashed = false',
        ];

        foreach ($properties as $key => $value) {
            $conditions[] = "appProperties has { key='{$key}' and value='{$value}' }";
        }

        $q = implode(' and ', $conditions);

        $response = $this->client()->files->listFiles([
            'q' => $q,
            'fields' => 'files(id, name, appProperties, parents)',
            'pageSize' => 1,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
            'corpora' => 'allDrives',
        ]);

        return $response->files[0] ?? null;
    }

    /**
     * Download a file from Google Drive.
     *
     * @param string $fileId
     * @return string Binary file contents
     * @throws Exception
     */
    public function download(string $fileId): string
    {
        return $this->readFile($fileId);
    }

    /**
     * Read a file content from Google Drive.
     *
     * @param string $fileId
     * @return string
     * @throws Exception
     */
    public function readFile(string $fileId): string
    {
        $response = $this->drive->files->get($fileId, [
            'alt' => 'media',
        ]);

        $body = $response->getBody();

        return $body->getContents();
    }

    /**
     * Get a file stream from Google Drive.
     *
     * @param string $fileId
     * @return StreamInterface
     * @throws Exception
     */
    public function streamFile(string $fileId): StreamInterface
    {
        $response = $this->drive->files->get($fileId, [
            'alt' => 'media',
        ]);

        return $response->getBody();
    }

    public function uploadFile(string $folderId, string $fileName, string $localPath): DriveFile
    {
        $fileMetadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$folderId],
        ]);

        $response = $this->drive->files->create(
            $fileMetadata,
            [
                'data' => file_get_contents($localPath),
                'mimeType' => mime_content_type($localPath) ?: 'application/octet-stream',
                'uploadType' => 'multipart',
                'supportsAllDrives' => true,
                'fields' => 'id,name'
            ]
        );

        return $response;
    }

    public function deleteFile(string $fileId): bool
    {
        try {
            $params = [];

            // Verificar si el archivo está en Shared Drive
            $file = $this->drive->files->get($fileId, ['fields' => 'driveId']);
            if (!empty($file->driveId)) {
                $params['supportsAllDrives'] = true;
            }

            $this->drive->files->delete($fileId, $params);
            return true;
        } catch (Exception $e) {
            logger()->error("Failed to delete Drive file: {$fileId}", [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Check if a files exists.
     *
     * @param string $folderId
     * @param string $fileName
     * @return bool
     * @throws Exception
     */
    public function fileExistsInFolder(string $folderId, string $fileName): bool
    {
        $response = $this->drive->files->listFiles([
            'q' => "'{$folderId}' in parents and name = '{$fileName}' and trashed = false",
            'fields' => 'files(id)',
            'pageSize' => 1,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ]);

        return !empty($response->files);
    }

    /**
     * Check if folder is in a Shared Drive
     */
    protected function isSharedDrive(string $folderId): bool
    {
        try {
            $folder = $this->drive->files->get($folderId, [
                'fields' => 'driveId'
            ]);
            return !empty($folder->driveId);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Find parent folder with appProperties recursively.
     *
     * @param DriveFile $file
     * @return DriveFile|null
     * @throws Exception
     */
    public function resolveParentWithMetadata(DriveFile $file): ?DriveFile
    {
        $drive = app(DriveService::class)->client();

        $parents = $file->parents ?? [];

        while (!empty($parents)) {

            $parentId = $parents[0];

            $parent = $drive->files->get($parentId, [
                'fields' => 'id, name, parents, appProperties'
            ]);

            if (!empty($parent->appProperties['company_id']) && !empty($parent->appProperties['bank'])) {
                return $parent;
            }

            $parents = $parent->parents ?? [];
        }

        return null;
    }

    /**
     * Get the underlying Google Drive client.
     *
     * @return Drive
     */
    public function client(): Drive
    {
        return $this->drive;
    }
}
