<?php

namespace App\Observers\SAT;

use App\Models\Company;
use App\Models\SAT\Article69B;

class Article69BObserver
{
    /**
     * Handle the Article69B "deleted" event.
     *
     * @param Article69B $article
     * @return void
     */
    public function deleted(Article69B $article): void
    {
        if ($article->trashed()) {
            $article->unsearchable();
        }

        foreach ($article->companies()->get() as $company) {
            $company->status = 'approved';
            $company->blacklist = null;
            $company->blacklist_status = null;
            $company->status_reason = Company::$reasons[Company::REASON_REMOVED_FROM_BLACKLIST];
            $company->save();
        }
    }

    /**
     * Handle the Article69B "saved" event.
     *
     * @param Article69B $article
     * @return void
     */
    public function saved(Article69B $article): void
    {
        // Only act on newly created records (not on update)
        if ($article->wasRecentlyCreated) {
            $this->addToBlacklist($article);
        }
    }

    /**
     * Handle the Article69B "restored" event.
     *
     * @param Article69B $article
     * @return void
     */
    public function restored(Article69B $article): void
    {
        $this->addToBlacklist($article);
    }

    /**
     * Shared method to add article and companies to blacklist.
     *
     * @param Article69B $article
     * @return void
     */
    protected function addToBlacklist(Article69B $article): void
    {
        $article->searchable();

        foreach ($article->companies()->get() as $company) {
            $company->status = 'inactive';
            $company->blacklist = 'article_69b';
            $company->blacklist_status = $article->status;
            $company->status_reason = Company::$reasons[Company::REASON_ARTICLE_69B];
            $company->save();
        }
    }
}
