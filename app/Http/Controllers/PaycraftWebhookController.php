<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaycraftWebhookController extends Controller
{
    public function __construct(
        private readonly PaycraftWebhookProcessor $processor,
    ) {}

    public function handleVa(Request $request): JsonResponse
    {
        $result = $this->processor->handle($request, Payment::METHOD_VA);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }

    public function handleQris(Request $request): JsonResponse
    {
        $result = $this->processor->handle($request, Payment::METHOD_QRIS);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
