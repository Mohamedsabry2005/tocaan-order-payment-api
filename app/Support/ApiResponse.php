<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse
{
    public static function success(
        string $message,
        mixed $data = [],
        int $status = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => self::normalizePayload($data),
        ], $status);
    }

    public static function error(
        string $message,
        mixed $errors = [],
        int $status = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'errors' => self::normalizePayload($errors),
        ], $status);
    }

    private static function normalizePayload(mixed $payload): mixed
    {
        if ($payload === []) {
            return new stdClass();
        }

        return $payload;
    }
}
