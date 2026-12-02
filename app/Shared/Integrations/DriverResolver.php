<?php

namespace App\Shared\Integrations;

use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;

/**
 * Picks the driver for one integration from config/integrations.php
 * (decision INT-D). Module providers call this when binding an interface.
 */
final class DriverResolver
{
    /**
     * @template TDriver of object
     *
     * @param  array<string, class-string<TDriver>>  $drivers  driver name => class
     * @return TDriver
     */
    public static function make(Application $app, string $integration, array $drivers): object
    {
        $name = (string) $app['config']->get("integrations.{$integration}.driver", 'fake');

        if (! array_key_exists($name, $drivers)) {
            throw new InvalidArgumentException(sprintf(
                'Driver integrasi "%s" untuk %s tidak dikenal. Pilihan: %s. Periksa INTEGRATION_%s_DRIVER.',
                $name, $integration, implode(', ', array_keys($drivers)), strtoupper($integration),
            ));
        }

        return $app->make($drivers[$name]);
    }
}
