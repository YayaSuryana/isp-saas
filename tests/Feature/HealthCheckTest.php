<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_reports_ok_when_all_services_are_up(): void
    {
        $response = $this->getJson(route('health'));

        $response->assertOk()
            ->assertJson([
                'database' => 'ok',
                'redis' => 'ok',
            ]);

        $this->assertNotEmpty($response->json('postgis_version'));
    }

    public function test_health_returns_503_when_redis_is_down(): void
    {
        Exceptions::fake();
        Redis::shouldReceive('connection')->andThrow(new RuntimeException('Connection refused'));

        $response = $this->getJson(route('health'));

        $response->assertServiceUnavailable()
            ->assertJson([
                'database' => 'ok',
                'redis' => 'error',
            ]);

        Exceptions::assertReported(RuntimeException::class);
    }
}
