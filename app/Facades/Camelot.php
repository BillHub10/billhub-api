<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

class Camelot extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return 'camelot';
    }
}
