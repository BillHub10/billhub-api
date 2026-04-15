<?php

namespace App\Services\Document;

use App\Models\Company;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CompanyDocumentUploader
{
    public function upload(Company $company, UploadedFile $file, string $type): Document
    {
        return DB::transaction(function () use ($company, $file, $type) {

            $fileExt  = $file->getClientOriginalExtension();
            $fileName = "{$company->id}.{$type}.{$fileExt}";
            $filePath = $file->storeAs("companies/{$company->id}", $fileName, 'public');

            $fileHash = hash_file_contents($file->getRealPath());

            $document = Document::updateOrCreate(
                [
                    'company_id'   => $company->id,
                    'hash_driver'  => config('hashing.files.driver'),
                    'hash'         => $fileHash,
                ],
                [
                    'type'       => $type,
                    'file_path'  => $filePath,
                    'file_name'  => $file->getClientOriginalName(),
                    'file_type'  => $file->getClientMimeType(),
                    'file_size'  => $file->getSize(),
                ]
            );

            if ($type === '32d') {
                $data = upload_32d($document);
                print_r('32D DATA:' . PHP_EOL);;
                print_r($data);
                print_r(PHP_EOL);
            }

            if ($type === 'csf') {
                $data = upload_csf($document);
                print_r('CSF DATA:' . PHP_EOL);;
                print_r($data);
                print_r(PHP_EOL);
            }

            return $document;
        });
    }
}
