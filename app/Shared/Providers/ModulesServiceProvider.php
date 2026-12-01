<?php

namespace App\Shared\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Registers the service provider of every module found in app/Modules.
 *
 * A module is picked up automatically when it has a
 * Providers/{Module}ServiceProvider.php extending ModuleServiceProvider.
 */
class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->moduleProviders() as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * @return list<class-string<ModuleServiceProvider>>
     */
    public function moduleProviders(): array
    {
        $providers = [];

        foreach (glob(app_path('Modules/*/Providers/*ServiceProvider.php')) ?: [] as $file) {
            $module = basename(dirname($file, 2));
            $class = 'App\\Modules\\'.$module.'\\Providers\\'.basename($file, '.php');

            if (is_subclass_of($class, ModuleServiceProvider::class)) {
                $providers[] = $class;
            }
        }

        return $providers;
    }
}
