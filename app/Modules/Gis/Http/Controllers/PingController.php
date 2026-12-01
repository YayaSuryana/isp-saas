<?php

namespace App\Modules\Gis\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'gis', 'status' => 'ok']);
    }
}
