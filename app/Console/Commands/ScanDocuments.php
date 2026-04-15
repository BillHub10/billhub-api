<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use App\Models\Document;
use Illuminate\Support\Str;

class ScanDocuments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:scan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan company folders in public/storage/companies and insert documents into the database';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $path = public_path('storage/companies');

        if (!is_dir($path)) {
            $this->error("The directory public/storage/companies does not exist.");
            return;
        }

        $directories = scandir($path);

        foreach ($directories as $company_id) {
            if ($company_id === '.' || $company_id === '..' || !Company::where('id', $company_id)->exists()) {
                continue;
            }

            $companyFolder = $path . DIRECTORY_SEPARATOR . $company_id;

            if (is_dir($companyFolder)) {
                $files = scandir($companyFolder);

                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') {
                        continue;
                    }

                    $fileParts = explode('.', $file);
                    if (count($fileParts) < 3) {
                        continue;
                    }

                    $fileType = $fileParts[1];
                    $fileExtension = end($fileParts);
                    $filePath = $companyFolder . DIRECTORY_SEPARATOR . $file;
                    $fileSize = filesize($filePath);
                    $fileHash = hash_file('sha256', $filePath);

                    Document::create([
                        'company_id' => $company_id,
                        'type' => $fileType,
                        'file_path' => $filePath,
                        'file_name' => $file,
                        'file_type' => $fileExtension,
                        'file_size' => $fileSize,
                        'hash_driver' => 'sha256',
                        'hash' => $fileHash,
                    ]);

                    $this->info("Inserted: {$file}");
                }
            }
        }
    }
}
