<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class LogServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap application logs.
     *
     * @return void
     */
    public function boot(): void
    {
        // Database
        if(config('database.log')) {
            DB::listen(function ($query) {
                Log::channel('database')->info($query->sql, [
                    $query->bindings,
                    $query->time
                ]);
            });
        }
    }

}
