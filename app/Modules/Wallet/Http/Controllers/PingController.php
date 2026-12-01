<?php

namespace App\Modules\Wallet\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'wallet', 'status' => 'ok']);
    }
}
