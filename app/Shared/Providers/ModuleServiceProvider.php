<?php

namespace App\Shared\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base service provider for every module in app/Modules.
 *
 * Loads the module's migrations from Database/Migrations, its API routes
 * from Routes/api.php under the /api/{slug} prefix, its web routes from
 * Routes/web.php without a prefix, and its views from Resources/views under
 * the {slug}:: namespace.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * URL segment and route name prefix of the module, e.g. "billing".
     */
    abstract public function slug(): string;

    public function boot(): void
    {
        $this->loadMigrationsFrom($this->modulePath('Database/Migrations'));
        $this->loadApiRoutes();
        $this->loadWebRoutes();
        $this->loadModuleViews();
    }

    public function modulePath(string $path = ''): string
    {
        $moduleDirectory = dirname((new ReflectionClass(static::class))->getFileName(), 2);

        return $path === '' ? $moduleDirectory : $moduleDirectory.DIRECTORY_SEPARATOR.$path;
    }

    private function loadApiRoutes(): void
    {
        $routesFile = $this->modulePath('Routes/api.php');

        if ($this->app->routesAreCached() || ! is_file($routesFile)) {
            return;
        }

        Route::middleware('api')
            ->prefix('api/'.$this->slug())
            ->name($this->slug().'.')
            ->group($routesFile);
    }

    private function loadWebRoutes(): void
    {
        $routesFile = $this->modulePath('Routes/web.php');

        if ($this->app->routesAreCached() || ! is_file($routesFile)) {
            return;
        }

        Route::middleware('web')->group($routesFile);
    }

    private function loadModuleViews(): void
    {
        $viewsDirectory = $this->modulePath('Resources/views');

        if (is_dir($viewsDirectory)) {
            $this->loadViewsFrom($viewsDirectory, $this->slug());
        }
    }
}
