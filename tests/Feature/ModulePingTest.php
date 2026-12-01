<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModulePingTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function moduleSlugs(): array
    {
        $slugs = ['core', 'customer', 'billing', 'wallet', 'network', 'device', 'helpdesk', 'gis', 'reporting'];

        return array_combine($slugs, array_map(fn (string $slug): array => [$slug], $slugs));
    }

    #[DataProvider('moduleSlugs')]
    public function test_module_ping_route_responds(string $slug): void
    {
        $this->assertSame(url("/api/{$slug}/ping"), route("{$slug}.ping"));

        $this->getJson(route("{$slug}.ping"))
            ->assertOk()
            ->assertExactJson(['module' => $slug, 'status' => 'ok']);
    }
}
