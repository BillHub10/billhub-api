<?php

namespace App\Http\Filters\API\V1\BankAccountUpload;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\BankAccount\GetRequest;

class BankAccountUploadFilter extends Filter
{
    /**
     * Sortable columns.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'filename',
        'md5',
        'status',
        'created_at',
        'updated_at',
    ];

    /**
     * Initialize a new filter instance.
     *
     * @param GetRequest $request
     * @return void
     */
    public function __construct(GetRequest $request)
    {
        parent::__construct($request);
    }
}
