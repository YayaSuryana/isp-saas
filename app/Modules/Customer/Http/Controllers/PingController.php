<?php

namespace App\Modules\Customer\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'customer', 'status' => 'ok']);
    }
}
