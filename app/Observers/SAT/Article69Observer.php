<?php

namespace App\Observers\SAT;

use App\Models\Company;
use App\Models\SAT\Article69;

class Article69Observer
{
    /**
     * Handle the Article69 "deleted" event.
     */
    public function deleted(Article69 $article): void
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
     * Handle the Article69 "saved" event.
     *
     * @param Article69 $article
     * @return void
     */
    public function saved(Article69 $article): void
    {
        // Only act on newly created records (not on update)
        if ($article->wasRecentlyCreated) {
            $this->addToBlacklist($article);
        }
    }

    /**
     * Handle the Article69 "restored" event.
     *
     * @param Article69 $article
     * @return void
     */
    public function restored(Article69 $article): void
    {
        $this->addToBlacklist($article);
    }

    /**
     * Shared method to add article and companies to blacklist.
     */
    protected function addToBlacklist(Article69 $article): void
    {
        $article->searchable();

        foreach ($article->companies()->get() as $company) {
            $company->status = 'inactive';
            $company->blacklist = 'article_69';
            $company->blacklist_status = $article->status;
            $company->status_reason = Company::$reasons[Company::REASON_ARTICLE_69];
            $company->save();
        }
    }
}
