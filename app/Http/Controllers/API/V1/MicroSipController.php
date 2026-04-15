<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\MicroSip\SyncDatabasesRequest;
use App\Models\MicroSip\Database;
use Illuminate\Http\JsonResponse;

class MicroSipController extends Controller
{
    /**
     * Sync MicroSIP databases.
     *
     * @param SyncDatabasesRequest $request
     * @return JsonResponse
     */
    public function syncDatabases(SyncDatabasesRequest $request): JsonResponse
    {
        foreach ($request->validated() as $db) {
            Database::updateOrCreate(
                ['full_path' => $db['full_path']],
                [
                    'name' => $db['name'],
                    'size_bytes' => $db['size_bytes'] ?? null,
                    'last_modified_at' => $db['last_modified_at'] ?? null,
                ]
            );
        }

        return $this->ok();
    }
}
