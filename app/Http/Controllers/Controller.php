<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /**
     * Ok.
     *
     * @return JsonResponse
     */
    public function ok(): JsonResponse
    {
        return response()->json([
            'message' => 'ok',
        ]);
    }

    /**
     * Not found.
     *
     * @return mixed
     */
    public function notFound(): mixed
    {
        return response('Not found', 404);
    }

    /**
     * Null.
     *
     * @return JsonResponse
     */
    public function null(): JsonResponse
    {
        return response()->json([
            'data' => null,
        ]);
    }
}
