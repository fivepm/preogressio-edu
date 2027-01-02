<?php

namespace App\Http\Controllers;

use App\Services\Bunny\BunnyVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BunnyWebhookController extends Controller
{
    public function __construct(
        private readonly BunnyVideoService $videoService,
    ) {}

    public function handleStream(Request $request): JsonResponse
    {
        $payload = $request->json()->all();
        if (! is_array($payload) || $payload === []) {
            $decoded = json_decode((string) $request->getContent(), true);
            $payload = is_array($decoded) ? $decoded : [];
        }

        $result = $this->videoService->handleWebhook($payload);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
