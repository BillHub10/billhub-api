<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait SyncFields
{
    /**
     * Boot the trait to add model event listeners.
     *
     * @return void
     */
    protected static function bootSyncFields(): void
    {
        static::updated(function ($model) {
            if (method_exists($model, 'syncFields')) {
                $model->syncFields();
            }
        });
    }

    /**
     * Sync specified columns with other tables based on the $syncs property.
     *
     * @return void
     */
    public function syncFields(): void
    {
        // Ensure the $syncs property is defined and is an array
        if (!property_exists($this, 'syncs') || !is_array($this->syncs)) {
            return;
        }

        // Get the dirty fields (fields that have been updated)
        $dirtyFields = $this->getDirty();

        foreach ($this->syncs as $relationship => $fields) {
            // Normalize $fields to an array if it's a string
            $fields = is_string($fields) ? [$fields] : $fields;

            // Filter dirty fields to only include those specified in $syncs
            $updateData = array_intersect_key($dirtyFields, array_flip($fields));

            // Skip updating if no valid dirty fields are found
            if (empty($updateData)) {
                continue;
            }

            $this->{$relationship}?->updateQuietly($updateData);
        }
    }
}
