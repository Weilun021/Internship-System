<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Controllers;

use App\Http\JsonResponse;
use App\Http\Request;

abstract class Controller
{
    protected function success(Request $request, array $data): JsonResponse
    {
        return response()->json([
            'status' => 'S',
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request->query('requestID'),
            'data' => $data,
        ])->header('Cache-Control', 'no-store, private');
    }
}
