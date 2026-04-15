<?php

namespace App\Support\SAT\Blacklist\Clients;

use App\Support\SAT\Blacklist\Documents\Article69B\Alleged;
use App\Support\SAT\Blacklist\Documents\Article69B\Cleared;
use App\Support\SAT\Blacklist\Documents\Article69B\Definitive;
use App\Support\SAT\Blacklist\Documents\Article69B\FavorableSentences;
use App\Support\SAT\Blacklist\Documents\Article69B\List69B;

class Article69B
{
    /**
     * Get the "alleged" (presuntos) article 69B list document handler.
     *
     * @return Alleged
     */
    public function alleged(): Alleged
    {
        return new Alleged();
    }

    /**
     * Get the "cleared" (desvirtuados) article 69B list document handler.
     *
     * @return Cleared
     */
    public function cleared(): Cleared
    {
        return new Cleared();
    }

    /**
     * Get the "definitive" (definitivos) article 69B list document handler.
     *
     * @return Definitive
     */
    public function definitive(): Definitive
    {
        return new Definitive();
    }

    /**
     * Get the "favorable sentences" (sentencias favorables) article 69B list document handler.
     *
     * @return FavorableSentences
     */
    public function favorableSentences(): FavorableSentences
    {
        return new FavorableSentences();
    }

    /**
     * Get the full 69B list document handler.
     *
     * @return List69B
     */
    public function full(): List69B
    {
        return new List69B();
    }
}
