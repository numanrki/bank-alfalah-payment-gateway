<?php

namespace Numanrki\BankAlfalah\Laravel;

use Illuminate\Support\ServiceProvider;
use Numanrki\BankAlfalah\BankAlfalah;
use Numanrki\BankAlfalah\Config;

class AlfaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/bankalfalah.php', 'bankalfalah');

        $this->app->singleton(BankAlfalah::class, function ($app) {
            $config = Config::fromArray($app['config']->get('bankalfalah', []));
            return new BankAlfalah($config);
        });

        $this->app->alias(BankAlfalah::class, 'bank-alfalah');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/config/bankalfalah.php' => config_path('bankalfalah.php'),
            ], 'bankalfalah-config');
        }
    }
}
