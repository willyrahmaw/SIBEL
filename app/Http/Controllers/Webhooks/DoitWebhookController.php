<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\DoitPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoitWebhookController extends Controller
{
    public function __invoke(Request $request, DoitPaymentService $doitService): JsonResponse
    {
        $rawBody = $request->getContent();
        $signatureHeader = $request->header('PayBridge-Signature');

        if (! $doitService->verifyWebhookSignature($signatureHeader, $rawBody)) {
            return response()->json([
                'message' => 'Invalid or expired PayBridge-Signature.',
            ], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json([
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        $transaction = $doitService->handleWebhook($payload);

        return response()->json([
            'received' => true,
            'transaction_id' => $transaction?->id,
            'status' => $transaction?->status?->value,
        ]);
    }
}
