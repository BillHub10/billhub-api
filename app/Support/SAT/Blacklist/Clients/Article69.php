<?php

namespace App\Support\SAT\Blacklist\Clients;

use App\Support\SAT\Blacklist\Documents\Article69\Enforceable;
use App\Support\SAT\Blacklist\Documents\Article69\Finalized;
use App\Support\SAT\Blacklist\Documents\Article69\Sentenced;
use App\Support\SAT\Blacklist\Documents\Article69\Unlocatable;

class Article69
{
    /**
     * Get the "enforceable" (exigibles) article 69 list document handler.
     *
     * @return Enforceable
     */
    public function enforceable(): Enforceable
    {
        return new Enforceable();
    }

    /**
     * Get the "finalized" (firmes) article 69 list document handler.
     *
     * @return Finalized
     */
    public function finalized(): Finalized
    {
        return new Finalized();
    }

    /**
     * Get the "sentenced" (sentencias) article 69 list document handler.
     *
     * @return Sentenced
     */
    public function sentenced(): Sentenced
    {
        return new Sentenced();
    }

    /**
     * Get the "unlocatable" (no localizados) article 69 list document handler.
     *
     * @return Unlocatable
     */
    public function unlocatable(): Unlocatable
    {
        return new Unlocatable();
    }
}
