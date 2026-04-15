<?php

namespace App\Support;

class DynamicFiller
{
    /**
     * Constructor.
     *
     * @param array $data
     */
    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (! property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    /**
     * Convert the object's properties to an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
