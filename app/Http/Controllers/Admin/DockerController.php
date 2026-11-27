<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DockerController extends Controller
{
    /**
     * Return the Navio (Docker management panel) embed URL for the iframe view.
     *
     * The URL comes from NAVIO_URL so deployments point at their own panel
     * without touching code. Empty NAVIO_URL means the feature is disabled —
     * the frontend shows a hint instead of a broken iframe.
     */
    public function embed(): JsonResponse
    {
        $url = rtrim((string) config('services.navio.url'), '/');

        return response()->json([
            'url' => $url ?: null,
            'enabled' => $url !== '',
        ]);
    }
}
