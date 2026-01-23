<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;


class ApiResponse
{
    public static function success($data, string $message = '', int $code = 200): JsonResponse
    {
        return response()->json([
            'data'        => $data,
            'status_code' => $code,
            'status'      => true,
            'message'     => $message,
        ], $code);
    }

    public static function error(string $message, int $code = 400, $data = null): JsonResponse
    {
        return response()->json([
            'data'        => $data,
            'status_code' => $code,
            'status'      => false,
            'message'     => $message,
        ], $code);
    }
}
