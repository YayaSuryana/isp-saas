<?php

namespace App\Modules\Reporting\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'reporting', 'status' => 'ok']);
    }
}
