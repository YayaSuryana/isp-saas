<?php

namespace App\Modules\Device\Integrations;

/**
 * Vendor detection and TR-069 parameter paths from config/acs-parameters.php
 * (decision ACS-C). Reads values out of a GenieACS device document, where a
 * parameter `A.B.C` is stored as {"A": {"B": {"C": {"_value": ...}}}}.
 */
final class GenieAcsParameters
{
    public const SSID = 'ssid';

    public const WIFI_PASSWORD = 'wifi_password';

    public const PPPOE_USERNAME = 'pppoe_username';

    public const MAC_ADDRESS = 'mac_address';

    public const SOFTWARE_VERSION = 'software_version';

    public const UPTIME = 'uptime';

    /**
     * @param  array{vendors: array<string, array{label: string, match: list<string>, parameters: array<string, list<string>>}>, default: array{parameters: array<string, list<string>>}}  $config
     */
    public function __construct(private array $config) {}

    public static function fromConfig(): self
    {
        return new self(config('acs-parameters'));
    }

    /**
     * Every candidate path of every vendor, for the NBI projection.
     *
     * @return list<string>
     */
    public function allPaths(): array
    {
        $paths = [];
        foreach ([...array_values($this->config['vendors']), $this->config['default']] as $vendor) {
            foreach ($vendor['parameters'] as $candidates) {
                array_push($paths, ...$candidates);
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Vendor label for acs_devices.vendor: the configured label when the
     * manufacturer matches, otherwise the manufacturer as reported.
     */
    public function vendorLabel(string $manufacturer): string
    {
        $key = $this->vendorKey($manufacturer);

        return $key === null ? $manufacturer : $this->config['vendors'][$key]['label'];
    }

    /**
     * First reported value of a field, or null.
     *
     * @param  array<string, mixed>  $document
     */
    public function read(array $document, string $field): ?string
    {
        foreach ($this->candidates($document, $field) as $path) {
            $value = self::value($document, $path);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Path to write a field to: the first candidate the device reports, else
     * the first candidate configured.
     *
     * @param  array<string, mixed>  $document
     */
    public function writePath(array $document, string $field): string
    {
        $candidates = $this->candidates($document, $field);

        foreach ($candidates as $path) {
            if (self::exists($document, $path)) {
                return $path;
            }
        }

        return $candidates[0];
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public static function value(array $document, string $path): ?string
    {
        $node = self::node($document, $path);

        if (! is_array($node) || ! array_key_exists('_value', $node) || $node['_value'] === null) {
            return null;
        }

        return is_bool($node['_value']) ? ($node['_value'] ? 'true' : 'false') : (string) $node['_value'];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    private function candidates(array $document, string $field): array
    {
        $key = $this->vendorKey((string) ($document['_deviceId']['_Manufacturer'] ?? ''));
        $parameters = $key === null ? $this->config['default']['parameters'] : $this->config['vendors'][$key]['parameters'];

        return $parameters[$field] ?? $this->config['default']['parameters'][$field];
    }

    private function vendorKey(string $manufacturer): ?string
    {
        $manufacturer = mb_strtolower($manufacturer);

        foreach ($this->config['vendors'] as $key => $vendor) {
            foreach ($vendor['match'] as $needle) {
                if ($needle !== '' && str_contains($manufacturer, mb_strtolower($needle))) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private static function exists(array $document, string $path): bool
    {
        return is_array(self::node($document, $path));
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private static function node(array $document, string $path): mixed
    {
        $node = $document;
        foreach (explode('.', $path) as $segment) {
            if (! is_array($node) || ! array_key_exists($segment, $node)) {
                return null;
            }
            $node = $node[$segment];
        }

        return $node;
    }
}
