<?php

namespace App\Support\SAT\Blacklist;

use App\Support\SAT\Blacklist\Clients\Article69;
use App\Support\SAT\Blacklist\Clients\Article69B;

class Client
{
    /**
     * Create a new Client instance.
     *
     * @return self
     */
    public static function make(): self
    {
        return new self();
    }

    /**
     * Article 69 client.
     *
     * @return Article69
     */
    public function article69(): Article69
    {
        return new Article69();
    }

    /**
     * Article 69B client.
     *
     * @return Article69B
     */
    public function article69B(): Article69B
    {
        return new Article69B();
    }
}
