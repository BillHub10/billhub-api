<?php

namespace App\Traits;

trait Sortable
{
    /**
     * Get sortable attributes.
     *
     * @return array
     */
    public function getSortableAttributes(): array
    {
        return $this->sortable ?? [];
    }
}
