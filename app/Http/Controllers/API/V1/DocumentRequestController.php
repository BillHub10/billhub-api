<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\DocumentRequest\DocumentRequestFilter;
use App\Http\Requests\API\V1\DocumentRequest\CreateRequest;
use App\Http\Requests\API\V1\DocumentRequest\DeleteRequest;
use App\Http\Requests\API\V1\DocumentRequest\GetRequest;
use App\Http\Requests\API\V1\DocumentRequest\UpdateRequest;
use App\Http\Requests\API\V1\DocumentRequest\UploadDocumentRequest;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\DocumentRequest\DocumentRequestResource;
use App\Models\DocumentRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DocumentRequestController extends Controller
{
    /**
     * Get all transactions.
     *
     * @param DocumentRequestFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(DocumentRequestFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $all = $request->boolean('all');
        if (! empty($request['query'])) {
            return DocumentRequestResource::collection(
                DocumentRequest::search($request['query'])->paginate($filter->paginate())
            );
        }

        if ($all) {
            return DocumentRequestResource::collection(DocumentRequest::all());
        }

        return DocumentRequestResource::collection(DocumentRequest::filter($filter)->paginate($filter->paginate()));
    }

    /**
     * Get transaction by ID.
     *
     * @param GetRequest $request
     * @return DocumentRequestResource
     */
    public function get(GetRequest $request): DocumentRequestResource
    {
        return new DocumentRequestResource(DocumentRequest::find($request['id']));
    }

    /**
     * Creates a transaction.
     *
     * @param CreateRequest $request
     * @return DocumentRequestResource
     */
    public function store(CreateRequest $request): DocumentRequestResource
    {
        $documentRequest = DocumentRequest::create($request->validated());
        return new DocumentRequestResource($documentRequest);
    }

    /**
     * Updates a transaction.
     *
     * @param UpdateRequest $request
     * @return DocumentRequestResource
     */
    public function update(UpdateRequest $request): DocumentRequestResource
    {
        $documentRequest = DocumentRequest::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new DocumentRequestResource($documentRequest);
    }

    /**
     * Deletes a transaction.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        DocumentRequest::find($request['id'])->delete();
        return response()->noContent();
    }

    /**
     * Get documents of a request.
     *
     * @param GetRequest $request
     * @return AnonymousResourceCollection
     */
    public function documents(GetRequest $request): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            DocumentRequest::find($request['id'])->documents()->get()
        );
    }

    /**
     * Add a document.
     *
     * @param UploadDocumentRequest $request
     * @param string $id
     * @return DocumentResource
     */
    public function addDocument(UploadDocumentRequest $request, string $id): DocumentResource
    {
        return DB::transaction(function () use ($id, $request) {
            $documentRequest = DocumentRequest::with('company')->findOrFail($id);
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
