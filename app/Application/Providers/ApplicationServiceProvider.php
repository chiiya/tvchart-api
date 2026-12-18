<?php declare(strict_types=1);

namespace App\Application\Providers;

use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Illuminate\Mail\Markdown;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider as LaravelTelescopeServiceProvider;

class ApplicationServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Application';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        // Mail templates print imported TMDB names inside Markdown links.
        Markdown::withSecuredEncoding();

        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));
        }
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        if ($this->app->isLocal()) {
            $this->app->register(IdeHelperServiceProvider::class);
            $this->app->register(LaravelTelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
            $this->app->register(HorizonServiceProvider::class);
        }
    }
}
