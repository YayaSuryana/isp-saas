<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    /**
     * Report the status of the database, PostGIS, and Redis.
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'postgis_version' => $this->postgisVersion(),
            'redis' => $this->checkRedis(),
        ];

        $isHealthy = $checks['database'] === 'ok'
            && $checks['postgis_version'] !== null
            && $checks['redis'] === 'ok';

        return response()->json($checks, $isHealthy ? 200 : 503);
    }

    private function checkDatabase(): string
    {
        try {
            DB::select('SELECT 1');

            return 'ok';
        } catch (Throwable $exception) {
            report($exception);

            return 'error';
        }
    }

    private function postgisVersion(): ?string
    {
        try {
            return DB::scalar('SELECT postgis_lib_version()');
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function checkRedis(): string
    {
        try {
            Redis::connection()->ping();

            return 'ok';
        } catch (Throwable $exception) {
            report($exception);

            return 'error';
        }
    }
}
