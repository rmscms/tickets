<?php

namespace RMS\Tickets;

use Illuminate\Support\ServiceProvider;

class TicketsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../config/tickets.php', 'tickets'
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'tickets');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/tickets.php' => config_path('tickets.php'),
        ], 'tickets-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'tickets-migrations');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/tickets'),
        ], 'tickets-views');

        // Publish assets
        $this->publishes([
            __DIR__.'/../resources/assets/css' => public_path('admin/css'),
        ], 'tickets-assets');

        $this->publishes([
            __DIR__.'/../resources/assets/js' => public_path('admin/js'),
        ], 'tickets-assets');

        $this->publishes([
            __DIR__.'/../resources/assets/js' => public_path('panel/js'),
        ], 'tickets-assets');
    }
}
