<?php

return [

    'bin' => [
        'pdftotext' => [
            'path' => env('PDFTOTEXT_BIN', '/usr/bin/pdftotext'),
        ],
        'tesseract' => [
            'path' => env('TESSERACT_BIN', '/usr/bin/tesseract'),
        ],
    ],

];
