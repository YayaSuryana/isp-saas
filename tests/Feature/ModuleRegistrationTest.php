<?php

namespace Tests\Feature;

use App\Shared\Providers\ModulesServiceProvider;
use Tests\TestCase;

class ModuleRegistrationTest extends TestCase
{
    private const MODULES = ['Core', 'Customer', 'Billing', 'Wallet', 'Network', 'Device', 'Helpdesk', 'Gis', 'Reporting'];

    public function test_every_module_service_provider_is_registered(): void
    {
        foreach (self::MODULES as $module) {
            $provider = "App\\Modules\\{$module}\\Providers\\{$module}ServiceProvider";

            $this->assertNotNull($this->app->getProvider($provider), "{$provider} belum terdaftar.");
        }

        $this->assertCount(count(self::MODULES), (new ModulesServiceProvider($this->app))->moduleProviders());
    }

    public function test_every_module_migration_directory_is_loaded(): void
    {
        $migrationPaths = array_map('realpath', $this->app->make('migrator')->paths());

        foreach (self::MODULES as $module) {
            $this->assertContains(realpath(app_path("Modules/{$module}/Database/Migrations")), $migrationPaths);
        }
    }
}
