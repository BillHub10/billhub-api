<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\Upload\UploadDocumentRequest;
use App\Http\Requests\API\V1\Upload\ValidateTokenRequest;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\DocumentRequest\DocumentRequestResource;
use App\Models\DocumentRequest;
use Illuminate\Support\Facades\DB;

class UploadController extends Controller
{
    /**
     * Generates a token.
     *
     * @param ValidateTokenRequest $request
     * @param string $token
     * @return DocumentRequestResource
     */
    public function validateToken(ValidateTokenRequest $request, string $token): DocumentRequestResource
    {
        return new DocumentRequestResource(
            DocumentRequest::with(['company' => function ($query) {
                $query->withoutGlobalScopes();
            }])->firstWhere('token', $token)
        );
    }

    /**
     * Upload a company document.
     *
     * @param UploadDocumentRequest $request
     * @param string $token
     * @return DocumentResource
     */
    public function uploadDocument(UploadDocumentRequest $request, string $token): DocumentResource
    {
        return DB::transaction(function () use ($request, $token) {
            $documentRequest = DocumentRequest::with('company')->firstWhere('token', $token);
            $company = $documentRequest->company;

            $file = $request->file('file');
            $type = $request->input('type');
            $fileExt = $file->getClientOriginalExtension();
            $fileName = "{$company->id}.{$type}.{$fileExt}";
            $filePath = $file->storeAs("companies/{$company->id}", $fileName, 'public');

            $fileHash = hash_file_contents($file->getRealPath());

            $document = $documentRequest->documents()->updateOrCreate([
                'hash_driver' => config('hashing.files.driver', 'sha256'),
                'hash' => $fileHash,
            ], [
                'type' => $type,
                'file_path' => $filePath,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);

            $additional = null;
            $data = null;

            if ($type === '32d') {
                $additional = 'opinion';
                $data = upload_32d($document);
            }

            if ($type === 'csf') {
                $additional = 'tax_situation_certificate';
                $data = upload_csf($document);
            }

            return (new DocumentResource($document))->additional(
                $additional ? [$additional => $data] : []
            );
        });
    }
}
