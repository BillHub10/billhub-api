<?php

namespace App\Support\Data;

use Illuminate\Support\Arr;

class Data
{

    /**
     * Get data from file.
     *
     * @param string $dataFile
     * @param string|null $key
     * @return mixed
     */
    static function get(string $dataFile, string $key = null): mixed
    {
        $dataDir = __DIR__ . '/files';
        $file = "$dataDir/$dataFile.php";
        $data = null;

        if(file_exists($file)) {
            $data = require($file);
        }

        if(is_string($key)) {
            return Arr::get($data, $key);
        }

        return $data;
    }

}
