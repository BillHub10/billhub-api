<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use MetoLabs\CamelotPHP\Camelot;

class CamelotServiceProvider extends ServiceProvider
{
    /**
     * Register services in the container.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton('camelot', function () {
            $env = $_ENV + $_SERVER;

            $env['PATH'] = implode(':', array_filter([
                config('services.camelot.bin.env'),
                $env['PATH'] ?? getenv('PATH'),
            ]));

            $camelot = new Camelot(
                null,
                null,
                null,
                config('services.camelot.bin.path'),
                $env,
            );

            $camelot->configuration()->setCwd(base_path());

            return $camelot;
        });
    }
}
