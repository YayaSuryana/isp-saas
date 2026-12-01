<?php

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'core', 'status' => 'ok']);
    }
}
